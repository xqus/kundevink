<?php

namespace App\Stats;

use App\Models\Site;
use App\Support\Format;
use Illuminate\Support\Carbon;

/**
 * Finds at most one suggestion for a period. These are fixed rules, so the same numbers
 * always give the same tip. The text only claims what the numbers can show.
 */
class Tip
{
    private const MIN_VISITORS = 30;

    /** Pages where nobody is expected to get in touch. */
    private const SKIP = '/personvern|privacy|cookie|vilk[aå]r|takk|kvittering|handlekurv|kasse|logg-?inn|login|wp-admin/iu';

    private function __construct(public readonly string $topic, public readonly string $text) {}

    /** The tip for a report. One that already applied in the period before is not repeated. */
    public static function fresh(Site $site, SiteStats $stats, Carbon $from, Carbon $to): ?self
    {
        $days = (int) round($from->diffInDays($to)) + 1;
        $earlier = self::find($site, $stats, $from->copy()->subDays($days), $from->copy()->subDay());

        return self::find($site, $stats, $from, $to, $earlier?->topic);
    }

    public static function find(Site $site, SiteStats $stats, Carbon $from, Carbon $to, ?string $skip = null): ?self
    {
        $totals = $stats->totals($from, $to);
        if ($totals->visitors < self::MIN_VISITORS) {
            return null;
        }

        if ($totals->leads === 0) {
            return $skip === 'quiet' ? null : new self('quiet', Format::number($totals->visitors).' besøkende var innom, men det kom ingen kundevink. Sjekk at telefonnummeret står øverst på siden, og at det kan trykkes på fra mobil.');
        }

        $quiet = $stats->top('page', $from, $to, 20)->first(fn ($page) => $page->leads === 0
            && $page->visitors >= self::MIN_VISITORS && $page->value !== '/' && 'page:'.$page->value !== $skip && ! preg_match(self::SKIP, $page->value));
        if ($quiet) {
            $title = PageTitles::for($site, [$quiet->value])[$quiet->value];

            return new self('page:'.$quiet->value, "Siden «{$title}» hadde ".Format::number($quiet->visitors).' besøkende, men ga ingen kundevink. Prøv å vise telefonnummeret ved siden av overskriften.');
        }

        $devices = $stats->top('device', $from, $to)->keyBy('value');
        $mobile = $devices['mobile'] ?? null;
        $desktop = $devices['desktop'] ?? null;
        if ($skip !== 'mobile' && $mobile && $desktop && $mobile->visits >= 50 && $desktop->visits >= 50 && $desktop->converted >= 3
            && $mobile->converted / $mobile->visits < 0.5 * $desktop->converted / $desktop->visits) {
            return new self('mobile', 'De som bruker mobil tar sjeldnere kontakt enn de som bruker PC. Åpne siden på din egen mobil, og se om det er lett å ringe eller sende skjema.');
        }

        $best = $stats->top('referrer', $from, $to, 1, 'leads')->first();
        if ($best && $best->value !== 'direct' && 'source:'.$best->value !== $skip && $best->leads >= 3 && $best->leads >= $totals->leads / 2) {
            return new self('source:'.$best->value, Format::value('referrer', $best->value).' ga '.Format::number($best->leads).' av '.Format::number($totals->leads).' kundevink. Sørg for at det du viser der, er oppdatert og har riktig telefonnummer.');
        }

        return null;
    }
}
