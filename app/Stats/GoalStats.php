<?php

namespace App\Stats;

use App\Models\Goal;
use App\Models\Site;
use App\Support\Format;
use App\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Goals are the pages and events the owner has picked, and every kind of lead: how often each was
 * reached, and how the visitors got there. The same name can have been counted as a lead on some days
 * and as another event on others, so both are always added together.
 * The way there is read from single visits, so it only goes as far back as those are kept.
 */
class GoalStats
{
    /** Ways to split the visits that reached a goal. */
    public const ORIGINS = ['referrer', 'channel', 'campaign', 'entry'];

    public const VISITORS = ['device', 'city', 'country'];

    /** Visits we read step by step. */
    public const MAX_JOURNEYS = 2000;

    /** Longer routes are cut in the middle, so that similar ones can be counted together. */
    private const MAX_STEPS = 5;

    public function __construct(private readonly Site $site, private readonly SiteStats $stats, private readonly Period $period) {}

    /** @return Collection<int, object{name: string, count: int, before: ?int, share: float, goal: ?Goal, isLead: ?bool}> the most reached first, with those nobody has reached yet. isLead is null until we have seen the event. */
    public function all(): Collection
    {
        $counts = $this->counts($this->period);
        $previous = $this->previous();
        $before = $previous ? $this->counts($previous) : null;
        $visits = $this->stats->totals($this->period->from, $this->period->to)->visits;
        $goals = $this->site->goals()->get()->keyBy('name');
        $seen = app(ActionRules::class)->known($this->site)->pluck('is_lead', 'name');
        $names = $counts->filter(fn (object $row) => $row->isLead)->keys()
            ->concat($goals->keys())
            ->map(strval(...))->unique()
            ->sortByDesc(fn (string $name) => $counts[$name]->actions ?? 0)->values();

        return $names->map(fn (string $name) => (object) [
            'name' => $name,
            'count' => $counts[$name]->actions ?? 0,
            'before' => $before === null ? null : ($before[$name]->actions ?? 0),
            'share' => $visits ? ($counts[$name]->visits ?? 0) / $visits : 0,
            'goal' => $goals[$name] ?? null,
            'isLead' => self::isLead($name, $goals[$name] ?? null, $seen),
        ]);
    }

    /** One goal in short, or null when there is no such goal. */
    public function find(string $name): ?object
    {
        return $this->all()->firstWhere('name', $name)
            ?? ($this->isKnown($name) ? (object) ['name' => $name, 'count' => 0, 'before' => null, 'share' => 0, 'goal' => null, 'isLead' => true] : null);
    }

    /** @param Collection<string, bool> $seen what each event counted as the last time it was sent */
    private static function isLead(string $name, ?Goal $goal, Collection $seen): ?bool
    {
        return $goal?->isPage() ? $goal->is_lead : ($seen[$name] ?? ($goal ? null : true));
    }

    private function isKnown(string $name): bool
    {
        return DB::table('daily_stats')->where(['site_id' => $this->site->id, 'dimension' => 'lead', 'value' => $name])->exists()
            || DB::table('events')->where(['site_id' => $this->site->id, 'kind' => 'action', 'name' => $name, 'is_lead' => true])
                ->where('day', '>=', $this->site->rawSince()->toDateString())->exists();
    }

    private function counts(Period $period): Collection
    {
        $stats = $this->stats->within($period);

        return collect(['lead', 'event'])
            ->flatMap(fn (string $dimension) => $stats->top($dimension, $period->from, $period->to, 500)->each(fn (object $row) => $row->isLead = $dimension === 'lead'))
            ->groupBy('value')->map(fn (Collection $rows) => (object) ['actions' => $rows->sum('actions'), 'visits' => $rows->sum('visits'), 'isLead' => $rows->contains('isLead', true)]);
    }

    private function previous(): ?Period
    {
        $previous = $this->period->previous();

        return $previous && $this->stats->within($previous)->covers($previous->from)
            && $this->stats->within($previous)->totals($previous->from, $previous->to)->visits > 0 ? $previous : null;
    }

    /**
     * Where the visits that reached the goal came from, and how large a share of each source did.
     *
     * @return Collection<int, object{value: string, reached: int, share: float}>
     */
    public function split(SiteStats $reached, string $dimension, int $limit = 8): Collection
    {
        $from = $this->rawFrom();
        $rows = $reached->top($dimension, $from, $this->period->to, $limit, 'visits');
        $all = $this->stats->top($dimension, $from, $this->period->to, 5000, 'visits')->keyBy('value');

        return $rows->each(function (object $row) use ($all) {
            $row->reached = $row->visits;
            $row->share = $row->visits / max(1, $row->visits, $all[$row->value]->visits ?? 0);
        });
    }

    /**
     * The visits that reached the goal, newest first, with the pages they opened on the way.
     *
     * @return Collection<int, object>
     */
    public function journeys(string $name, ?Goal $goal): Collection
    {
        $rows = $this->stats->reached($name, $this->rawFrom(), $this->period->to)->limit(self::MAX_JOURNEYS)->get()->collect();
        $views = $rows->chunk(500)->flatMap(fn (Collection $chunk) => DB::table('events')
            ->where(['site_id' => $this->site->id, 'kind' => 'pageview'])
            ->whereIn('visit_id', $chunk->pluck('visit_id'))->whereIn('day', $chunk->pluck('day')->unique())
            ->orderBy('occurred_at')->orderBy('id')->get(['id', 'visit_id', 'path', 'occurred_at']))->groupBy('visit_id');

        return $rows->each(function (object $row) use ($views, $goal) {
            $pages = $views[$row->visit_id] ?? collect();
            // The page itself is the goal, so the way there ends before it.
            $pages = $goal?->isPage()
                ? $pages->takeUntil(fn (object $view) => $view->path === $row->path && $view->occurred_at >= $row->occurred_at)
                : $pages->filter(fn (object $view) => [$view->occurred_at, $view->id] < [$row->occurred_at, $row->id]);
            $steps = $pages->pluck('path')->values();
            if (! $goal?->isPage() && $steps->isEmpty()) {
                $steps->push($row->path);
            }
            // The same page again is not a new step.
            $row->steps = $steps->filter(fn (string $path, int $i) => $i === 0 || $steps[$i - 1] !== $path)->values()->all();
            $row->seconds = max(0, (int) Carbon::parse($row->started_at)->diffInSeconds(Carbon::parse($row->occurred_at)));
        });
    }

    /**
     * The routes most visits took. Null stands for pages left out of a long one.
     *
     * @param  Collection<int, object>  $journeys
     * @return Collection<int, object{steps: list<?string>, count: int}>
     */
    public static function routes(Collection $journeys, int $limit = 8): Collection
    {
        return $journeys->map(function (object $journey) {
            $steps = $journey->steps;

            return count($steps) > self::MAX_STEPS ? [$steps[0], null, ...array_slice($steps, 2 - self::MAX_STEPS)] : $steps;
        })
            ->groupBy(fn (array $steps) => json_encode($steps))
            ->map(fn (Collection $same) => (object) ['steps' => $same->first(), 'count' => $same->count()])
            ->sortByDesc('count')->take($limit)->values();
    }

    /**
     * The last page before the goal, or the page it happened on. Empty when the visit began at the goal.
     *
     * @param  Collection<int, object>  $journeys
     * @return Collection<string, int>
     */
    public static function lastPages(Collection $journeys, int $limit = 8): Collection
    {
        return $journeys->countBy(fn (object $journey) => end($journey->steps) ?: '')->sortDesc()->take($limit);
    }

    /** What has to happen on the site. */
    public static function condition(string $name, ?Goal $goal): string
    {
        return match (true) {
            (bool) $goal?->isPage() => 'Noen åpner '.(str_contains($goal->pattern, '*') ? 'en side som passer med ' : '').$goal->pattern,
            $name === 'phone' => 'Noen trykker på et telefonnummer',
            $name === 'email' => 'Noen trykker på en e-postadresse',
            $name === 'form' => 'Noen sender et skjema',
            default => 'Nettsiden melder fra om «'.Format::action($name).'»',
        };
    }

    private function rawFrom(): Carbon
    {
        return $this->period->from->copy()->max($this->site->rawSince());
    }
}
