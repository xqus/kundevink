<?php

namespace App\Stats;

use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Leads
{
    /**
     * Sets the number of leads in some visits again, after their events have changed.
     *
     * @param  Collection<int, int>  $visits
     */
    public static function recount(Site $site, Collection $visits): void
    {
        DB::table('visits')->where('site_id', $site->id)->where('day', '>=', $site->rawSince()->toDateString())->whereIn('id', $visits)->update([
            'leads' => DB::raw('(select count(*) from events where events.visit_id = visits.id and events.day = visits.day and events.is_lead = 1)'),
        ]);
    }
}
