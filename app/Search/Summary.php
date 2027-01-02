<?php

namespace App\Search;

use App\Support\Format;

/** Says in plain words how the site did on Google. */
class Summary
{
    private const RESULTS_PER_PAGE = 10;

    /** With fewer impressions than this, "1 av 3 visninger" says nothing. */
    private const ENOUGH_IMPRESSIONS = 10;

    /** @param  object{clicks: int, impressions: int, rate: ?float, position: ?float}  $total */
    public static function details(object $total): string
    {
        return trim(self::rate($total).' '.self::position((float) $total->position));
    }

    private static function rate(object $total): string
    {
        $rate = (float) $total->rate;
        if (! $total->clicks || $total->impressions < self::ENOUGH_IMPRESSIONS) {
            return '';
        }
        $share = Format::percent($rate, $rate < 0.001 ? 2 : 1);

        return $rate > 0.5
            ? "Mer enn halvparten av visningene ble til et klikk ({$share})."
            : 'Omtrent 1 av '.Format::number(round(1 / $rate))." visninger ble til et klikk ({$share}).";
    }

    private static function position(float $position): string
    {
        $page = (int) ceil($position / self::RESULTS_PER_PAGE);
        $where = match (true) {
            $position <= 3 => 'blant de tre øverste treffene',
            $page === 1 => 'på første side i søket',
            $page === 2 => 'rundt side 2 i søket',
            default => 'rundt side '.Format::number($page).' i søket. Så langt er det få som blar',
        };

        return 'Plasseringen var '.Format::number($position, 1)." i snitt, altså {$where}.";
    }
}
