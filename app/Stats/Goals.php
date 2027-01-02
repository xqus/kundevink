<?php

namespace App\Stats;

use App\Models\Goal;
use App\Models\Site;
use App\Tracking\HitProcessor;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Saves the goals that are pages, and counts them in the days that still have raw visits. */
class Goals
{
    public function __construct(private readonly Rollup $rollup) {}

    /** @param array{name: string, pattern: string, is_lead: bool} $data */
    public function create(Site $site, array $data): Goal
    {
        return $this->whileHitsWait(function () use ($site, $data) {
            $goal = $site->goals()->create($data);
            $this->fill($site, $goal);

            return $goal;
        }, $site);
    }

    /** @param array{name: string, pattern: string, is_lead: bool} $data */
    public function update(Site $site, Goal $goal, array $data): void
    {
        $this->whileHitsWait(function () use ($site, $goal, $data) {
            $before = $goal->getOriginal();
            $goal->update($data);
            if ($goal->name !== $before['name']) {
                $this->events($goal)->update(['name' => $goal->name]);
                // Older days only have totals. Ignored where the new name already has one.
                DB::update("update ignore daily_stats set value = ? where site_id = ? and dimension in ('lead', 'event') and value = ?", [$goal->name, $site->id, $before['name']]);
            }
            if ($goal->pattern !== $before['pattern']) {
                $this->clear($site, $goal);
                $this->fill($site, $goal);
            } elseif ($goal->is_lead !== (bool) $before['is_lead']) {
                $this->events($goal)->update(['is_lead' => $goal->is_lead]);
                $this->recount($site, $goal);
            }
        }, $site);
    }

    public function delete(Site $site, Goal $goal): void
    {
        $this->whileHitsWait(function () use ($site, $goal) {
            $this->clear($site, $goal);
            $goal->delete();
        }, $site);
    }

    /** How many visits have reached the goal, in the days that still have raw visits. */
    public function reached(Goal $goal): int
    {
        return $this->events($goal)->count();
    }

    /** New hits would otherwise be counted twice, or not at all, while old ones are gone through. */
    private function whileHitsWait(callable $change, Site $site): mixed
    {
        return Cache::lock(HitProcessor::LOCK, 300)->block(20, function () use ($change, $site) {
            $result = DB::transaction($change);
            $this->rollup->redo($site);

            return $result;
        });
    }

    /** The first page view in each visit that matches becomes an action of its own. */
    private function fill(Site $site, Goal $goal): void
    {
        $views = fn () => DB::table('events')->where(['site_id' => $site->id, 'kind' => 'pageview'])
            ->where('day', '>=', $site->rawSince()->toDateString());
        $paths = $views()->distinct()->pluck('path')->filter(fn (string $path) => $goal->matches($path))->values();
        $first = $paths->chunk(500)
            ->flatMap(fn (Collection $chunk) => $views()->whereIn('path', $chunk)->groupBy('visit_id', 'day')->selectRaw('visit_id, min(id) as id')->get())
            ->groupBy('visit_id')->map(fn (Collection $rows) => $rows->min('id'));

        foreach ($first->chunk(1000) as $chunk) {
            DB::table('events')->insertUsing(
                ['site_id', 'visit_id', 'day', 'hour', 'occurred_at', 'kind', 'name', 'is_lead', 'path', 'goal_id'],
                $views()->whereIn('id', $chunk->values())->selectRaw("site_id, visit_id, day, hour, occurred_at, 'action', ?, ?, path, ?", [$goal->name, $goal->is_lead, $goal->id]),
            );
            Leads::recount($site, $chunk->keys());
        }
    }

    private function clear(Site $site, Goal $goal): void
    {
        $visits = $this->events($goal)->pluck('visit_id');
        $this->events($goal)->delete();
        foreach ($visits->chunk(1000) as $chunk) {
            Leads::recount($site, $chunk);
        }
    }

    private function recount(Site $site, Goal $goal): void
    {
        foreach ($this->events($goal)->pluck('visit_id')->chunk(1000) as $chunk) {
            Leads::recount($site, $chunk);
        }
    }

    private function events(Goal $goal): Builder
    {
        return DB::table('events')->where(['site_id' => $goal->site_id, 'goal_id' => $goal->id])
            ->where('day', '>=', $goal->site->rawSince()->toDateString());
    }
}
