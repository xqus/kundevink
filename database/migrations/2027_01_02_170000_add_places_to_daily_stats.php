<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Daily totals for each city with its country, for the finished days that still have raw visits. New days get them every night. */
    public function up(): void
    {
        foreach (DB::table('sites')->whereNotNull('rolled_through')->get(['id', 'rolled_through']) as $site) {
            DB::table('daily_stats')->insertOrIgnoreUsing(
                ['site_id', 'dimension', 'day', 'value', 'visitors', 'visits', 'converted', 'pageviews', 'leads', 'seconds', 'actions'],
                DB::table('visits')->where('site_id', $site->id)->where('day', '<=', $site->rolled_through)
                    ->selectRaw("site_id, 'place', day, left(concat(country, '/', city), 255) as place, count(distinct visitor), count(*),
                        sum(leads > 0), sum(pageviews), sum(leads), sum(seconds), 0")
                    ->groupBy('site_id', 'day', DB::raw("left(concat(country, '/', city), 255)")),
            );
        }
    }

    public function down(): void
    {
        DB::table('daily_stats')->where('dimension', 'place')->delete();
    }
};
