<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ShowsOpenAccounts;
use App\Models\Site;
use App\Stats\Chart;
use App\Stats\PublicParts;
use App\Stats\SiteStats;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** The page anyone can open, with only the parts the owner has chosen. */
class PublicController extends Controller
{
    private const PERIODS = ['7d', '4w', '3m', '12m'];

    public function __invoke(Request $request, string $publicId): View|Response
    {
        $site = Site::with('account')->where('public_id', $publicId)->where('is_public', true)->firstOrFail();
        if ($site->account->isClosed()) {
            return ShowsOpenAccounts::unavailable();
        }
        $parts = PublicParts::chosen($site);

        // Filters, free dates and single days could reveal what the owner has left out.
        $preset = in_array($request->query('period'), self::PERIODS, true) ? $request->query('period') : '4w';
        $period = Period::fromRequest(new Request(['period' => $preset]), $site);
        $stats = new SiteStats($site);

        $panels = [];
        $sum = null; // Shares are of every lead, also those without a row.
        foreach (PublicParts::panels($parts) as $dimensions) {
            $panel = [];
            foreach ($dimensions as $dimension) {
                $rows = $stats->top($dimension, $period->from, $period->to, 500);
                $sum = $dimension === 'lead' ? $rows->sum('actions') : $sum;
                $rows = $rows->take(8);
                $panel[$dimension] = $dimension === 'lead' ? $rows : $rows->where('visitors', '>=', PublicParts::MIN_VISITORS)->values();
            }
            $panels[] = $panel;
        }

        $metrics = PublicParts::metrics($parts);

        return view('dashboard.public', [
            'site' => $site,
            'period' => $period,
            'periods' => array_intersect_key(Period::PRESETS, array_flip(self::PERIODS)),
            'chart' => (new Chart($site, $stats, $period))->data($metrics),
            'metric' => in_array($request->query('metric'), $metrics, true) ? $request->query('metric') : $metrics[0],
            'panels' => $panels,
            'sum' => $sum,
            'showLeads' => in_array('leads', $parts, true),
        ]);
    }
}
