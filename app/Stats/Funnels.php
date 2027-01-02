<?php

namespace App\Stats;

use App\Models\Funnel;
use App\Models\FunnelStep;
use App\Models\Site;
use Illuminate\Support\Facades\DB;

/** Saves funnels, and counts them in the days that still have raw visits. */
class Funnels
{
    public const MIN_STEPS = 2;

    public const MAX_STEPS = 8;

    /** Each funnel is counted every night, and on the page that lists them. */
    public const MAX_PER_SITE = 20;

    public function __construct(private readonly Rollup $rollup) {}

    /** @param list<array{kind: string, value: string, goal_id: ?int}> $steps */
    public function save(Site $site, ?Funnel $funnel, string $name, array $steps): Funnel
    {
        return DB::transaction(function () use ($site, $funnel, $name, $steps) {
            // The nightly job must not finish a day in between, without this funnel.
            $site = Site::whereKey($site->id)->lockForUpdate()->sole();

            $before = $funnel?->steps()->get()->map(fn (FunnelStep $step) => [$step->kind, $step->value, $step->goal_id])->all();
            if ($before === array_map(fn (array $step) => [$step['kind'], $step['value'], $step['goal_id']], $steps)) {
                $funnel->update(['name' => $name]);

                return $funnel;
            }

            $data = ['name' => $name, 'counted_from' => $site->rawSince()->max($site->firstDay())->toDateString()];
            $funnel ? $funnel->update($data) : $funnel = $site->funnels()->create($data);
            // Totals for the old steps say nothing about the new ones.
            DB::table('funnel_daily_stats')->where('funnel_id', $funnel->id)->delete();
            $funnel->steps()->delete();
            $funnel->steps()->createMany(array_map(fn (array $step, int $i) => $step + ['position' => $i + 1], $steps, array_keys($steps)));
            $funnel->load('steps.goal');
            if ($site->rolled_through && $funnel->counted_from <= $site->rolled_through) {
                $this->rollup->saveFunnel($site, $funnel, $funnel->counted_from, $site->rolled_through);
            }

            return $funnel;
        });
    }
}
