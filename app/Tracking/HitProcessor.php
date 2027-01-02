<?php

namespace App\Tracking;

use App\Models\ActionRule;
use App\Models\Goal;
use App\Stats\ActionRules;
use App\Support\OlderNames;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Turns waiting hits into visits and events, in the order they arrived. */
class HitProcessor
{
    /** Held while hits are processed, and while old ones are counted again. */
    public const LOCK = 'hits-processing';

    private const BATCH = 500;

    /** @var array<int, array<string, bool>> */
    private array $rules = [];

    /** @var array<int, Collection<int, Goal>> */
    private array $goals = [];

    /** @var array<string, string> */
    private array $titles = [];

    /** @var array<string, true> */
    private array $places = [];

    /** Processes everything that waits. One run at a time keeps visits consistent. */
    public function drain(): int
    {
        $lock = Cache::lock(self::LOCK, 300);
        if (! $lock->get()) {
            return 0;
        }

        $done = 0;
        $until = now()->addSeconds(240);
        try {
            do {
                $rows = DB::table('incoming_hits')->whereNull('failed_at')->orderBy('id')->limit(self::BATCH)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $this->rules = $this->goals = $this->titles = $this->places = [];
                try {
                    DB::transaction(fn () => $this->store($rows->all()));
                } catch (Throwable) {
                    // One bad hit must not hold back the rest, so take them one by one.
                    $this->storeOneByOne($rows->all());
                }
                $done += $rows->count();
            } while ($rows->count() === self::BATCH && now()->lt($until));
        } finally {
            $lock->release();
        }

        return $done;
    }

    private function storeOneByOne(array $rows): void
    {
        foreach ($rows as $row) {
            $this->rules = $this->goals = $this->titles = $this->places = [];
            try {
                DB::transaction(fn () => $this->store([$row]));
            } catch (Throwable $e) {
                Log::error('A hit could not be processed', ['id' => $row->id, 'error' => $e->getMessage()]);
                DB::table('incoming_hits')->where('id', $row->id)->update(['failed_at' => now()]);
            }
        }
    }

    private function store(array $rows): void
    {
        foreach ($rows as $row) {
            $this->process(OlderNames::hit(json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR)));
        }
        DB::table('incoming_hits')->whereIn('id', array_column($rows, 'id'))->delete();
    }

    private function process(array $hit): void
    {
        $this->rememberPlace($hit);
        $visit = DB::table('visits')
            ->where(['site_id' => $hit['site_id'], 'day' => $hit['day'], 'visitor' => $hit['visitor']])
            ->orderByDesc('id')
            ->first(['id', 'last_seen_at', 'country']);

        // The place can be missing from the first hits, such as when the location data was not downloaded yet.
        if ($visit && $visit->country === '' && ($hit['country'] ?? '') !== '') {
            $this->update($visit->id, $hit, ['country' => $hit['country'], 'city' => $hit['city']]);
        }

        if ($hit['kind'] === 'time') {
            if ($visit) {
                $this->update($visit->id, $hit, ['seconds' => DB::raw('seconds + '.(int) $hit['seconds'])]);
            }

            return;
        }

        // A tab can lie open for an hour before the phone number is clicked. Only a new
        // page starts a new visit, so the click keeps the source it came from.
        $timeout = config('product.visit_timeout_minutes');
        $expired = $visit && Carbon::parse($visit->last_seen_at)->addMinutes($timeout)->lt($hit['at']);
        $visitId = $visit && ! ($expired && $hit['kind'] === 'view') ? $visit->id : $this->start($hit);

        if ($hit['kind'] === 'view') {
            $this->event($visitId, $hit, 'pageview', '', false);
            $this->update($visitId, $hit, ['pageviews' => DB::raw('pageviews + 1'), 'exit_path' => $hit['path']]);
            $this->rememberTitle($hit);
            $this->reachGoals($visitId, $hit);

            return;
        }

        $name = $hit['name'] !== '' ? $hit['name'] : 'other';
        $counts = $this->rules($hit['site_id'])[$name] ?? $hit['kind'] === 'lead';

        // Trying the same number twice is still one enquiry. Funnels need to know when it happened again.
        $repeated = $counts && $this->hasLead($visitId, $hit, $name);
        $this->event($visitId, $hit, $repeated ? 'repeat' : 'action', $name, $counts && ! $repeated);
        $this->update($visitId, $hit, $counts && ! $repeated ? ['leads' => DB::raw('leads + 1')] : []);
    }

    /** The page can be a goal in itself. Then it also becomes an action, which counts once in each visit. */
    private function reachGoals(int $visitId, array $hit): void
    {
        $this->goals[$hit['site_id']] ??= Goal::where('site_id', $hit['site_id'])->whereNotNull('pattern')->orderBy('id')->get();
        foreach ($this->goals[$hit['site_id']] as $goal) {
            if ($goal->matches($hit['path']) && ! $this->hasReached($visitId, $hit, $goal)) {
                $this->event($visitId, ['meta' => null] + $hit, 'action', $goal->name, (bool) $goal->is_lead, $goal->id);
                $this->update($visitId, $hit, $goal->is_lead ? ['leads' => DB::raw('leads + 1')] : []);
            }
        }
    }

    private function hasReached(int $visitId, array $hit, Goal $goal): bool
    {
        return DB::table('events')->where(['visit_id' => $visitId, 'day' => $hit['day'], 'goal_id' => $goal->id])->exists();
    }

    private function hasLead(int $visitId, array $hit, string $name): bool
    {
        return DB::table('events')->where(['visit_id' => $visitId, 'day' => $hit['day'], 'name' => $name, 'is_lead' => true])->exists();
    }

    private function start(array $hit): int
    {
        DB::table('sites')->where('id', $hit['site_id'])->whereNull('first_hit_at')->update(['first_hit_at' => $hit['at']]);

        return DB::table('visits')->insertGetId([
            'started_at' => $hit['at'],
            'last_seen_at' => $hit['at'],
            'entry_path' => $hit['path'],
            'exit_path' => $hit['path'],
            ...array_intersect_key($hit, array_flip([
                'site_id', 'day', 'hour', 'visitor', 'source', 'channel', 'utm_source', 'utm_medium', 'utm_campaign',
                'country', 'city', 'language', 'device', 'browser', 'system',
            ])),
        ]);
    }

    private function update(int $visitId, array $hit, array $values): void
    {
        DB::table('visits')->where(['id' => $visitId, 'day' => $hit['day']])->update(['last_seen_at' => $hit['at']] + $values);
    }

    private function event(int $visitId, array $hit, string $kind, string $name, bool $isLead, ?int $goalId = null): void
    {
        DB::table('events')->insert([
            'site_id' => $hit['site_id'],
            'visit_id' => $visitId,
            'day' => $hit['day'],
            'hour' => $hit['hour'],
            'occurred_at' => $hit['at'],
            'kind' => $kind,
            'name' => $name,
            'is_lead' => $isLead,
            'path' => $hit['path'],
            'meta' => empty($hit['meta']) ? null : json_encode($hit['meta'], JSON_THROW_ON_ERROR),
            'goal_id' => $goalId,
        ]);
    }

    private function rememberTitle(array $hit): void
    {
        $key = $hit['site_id'].$hit['path'];
        if ($hit['title'] === '' || ($this->titles[$key] ?? null) === $hit['title']) {
            return;
        }
        $this->titles[$key] = $hit['title'];
        DB::table('pages')->upsert(
            ['site_id' => $hit['site_id'], 'path' => $hit['path'], 'title' => $hit['title']],
            ['site_id', 'path'],
            ['title'],
        );
    }

    /** The first hit from a city decides where it is on the map. */
    private function rememberPlace(array $hit): void
    {
        $key = ($hit['country'] ?? '').'/'.($hit['city'] ?? '');
        if (empty($hit['spot']) || isset($this->places[$key])) {
            return;
        }
        $this->places[$key] = true;
        DB::table('places')->insertOrIgnore(['country' => $hit['country'], 'city' => $hit['city'], 'lat' => $hit['spot'][0], 'lon' => $hit['spot'][1]]);
    }

    private function rules(int $siteId): array
    {
        return $this->rules[$siteId] ??= ActionRule::where('site_id', $siteId)->whereIn('name', ActionRules::AUTOMATIC)->pluck('is_lead', 'name')->all();
    }
}
