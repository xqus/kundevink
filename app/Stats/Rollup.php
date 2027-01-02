<?php

namespace App\Stats;

use App\Models\Funnel;
use App\Models\Site;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Saves daily totals, so that reports stay fast and raw visits can be deleted. */
class Rollup
{
    /** Rolls up every finished day the site is missing. */
    public function catchUp(Site $site): void
    {
        $yesterday = $site->today()->subDay()->toDateString();
        $next = $site->rolled_through
            ? Carbon::parse($site->rolled_through)->addDay()->toDateString()
            : DB::table('visits')->where('site_id', $site->id)->min('day');

        // Hits from a finished day may still be waiting to be processed.
        $waiting = DB::table('incoming_hits')->whereNull('failed_at')->min('day');

        $last = $waiting ? min($yesterday, Carbon::parse($waiting)->subDay()->toDateString()) : $yesterday;

        if ($next && $next <= $last) {
            DB::transaction(function () use ($site, $next, $last) {
                // A funnel that is being saved counts the finished days itself.
                DB::table('sites')->where('id', $site->id)->lockForUpdate()->value('id');
                $this->save($site, $next, $last);
                $site->update(['rolled_through' => $last]);
            });
        }
    }

    private function save(Site $site, string $from, string $to): void
    {
        DB::table('daily_stats')->where('site_id', $site->id)->whereBetween('day', [$from, $to])->delete();
        $stats = new SiteStats($site);

        foreach (Dimension::all() as $dimension) {
            $rows = DB::query()->fromSub($stats->rollupQuery($dimension, $from, $to), 'r')
                ->selectRaw('?, ?, r.day, r.value, r.visitors, r.visits, r.converted, r.pageviews, r.leads, r.seconds, r.actions', [$site->id, $dimension]);

            DB::table('daily_stats')->insertUsing(
                ['site_id', 'dimension', 'day', 'value', 'visitors', 'visits', 'converted', 'pageviews', 'leads', 'seconds', 'actions'],
                $rows,
            );
        }
        foreach ($site->funnels()->with('steps.goal')->get() as $funnel) {
            $this->saveFunnel($site, $funnel, $from, $to);
        }
    }

    /** Counts a funnel in finished days. Its steps and their goals must be loaded. */
    public function saveFunnel(Site $site, Funnel $funnel, string $from, string $to): void
    {
        DB::table('funnel_daily_stats')->where('funnel_id', $funnel->id)->whereBetween('day', [$from, $to])->delete();
        DB::table('funnel_daily_stats')->insertUsing(
            ['funnel_id', 'day', 'position', 'visits'],
            DB::query()->fromSub(FunnelStats::count($site, new SiteStats($site), $funnel, $from, $to), 'counted')->selectRaw('?, day, position, visits', [$funnel->id]),
        );
    }

    /** Recounts the days that still have raw visits, after a rule has changed. */
    public function redo(Site $site): void
    {
        $first = DB::table('visits')->where('site_id', $site->id)->min('day');
        if ($first && $site->rolled_through && $first <= $site->rolled_through) {
            DB::transaction(fn () => $this->save($site, $first, $site->rolled_through));
        }
    }
}
