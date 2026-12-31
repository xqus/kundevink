<?php

namespace App\Stats;

use App\Models\Site;

/**
 * What an owner can show on the public page. Visitors are always there.
 * Single visits are not a choice, because the page is for everyone.
 */
class PublicParts
{
    /** Part => [label, key figures, dimensions]. */
    public const ALL = [
        'sidevisninger' => ['Sidevisninger', ['sidevisninger'], []],
        'besok' => ['Besøk', ['besok'], []],
        'tid' => ['Tid på siden', ['tid'], []],
        'sider' => ['Mest besøkte sider', [], ['side']],
        'henvisere' => ['Hvor de besøkende kommer fra', [], ['henviser', 'kanal']],
        'steder' => ['Byer og land', [], ['by', 'land']],
        'enheter' => ['Enhet, nettleser og system', [], ['enhet', 'nettleser', 'system']],
        'kundevink' => ['Kundevink: antall, type og hvor mange som tok kontakt', ['kundevink', 'andel'], ['kundevink']],
    ];

    private const DEFAULT = ['sidevisninger'];

    /** Rows with fewer visitors are left out, so that nobody stands out on a page anyone can open. */
    public const MIN_VISITORS = 5;

    /** @return list<string> */
    public static function chosen(Site $site): array
    {
        return array_values(array_intersect(array_keys(self::ALL), $site->public_parts ?? self::DEFAULT));
    }

    /**
     * @param  list<string>  $parts
     * @return list<string>
     */
    public static function metrics(array $parts): array
    {
        $chosen = array_merge(['besokende'], ...array_map(fn (string $part) => self::ALL[$part][1], $parts));

        return array_values(array_intersect(array_keys(Chart::METRICS), $chosen));
    }

    /**
     * @param  list<string>  $parts
     * @return list<list<string>>
     */
    public static function panels(array $parts): array
    {
        return array_values(array_filter(array_map(fn (string $part) => self::ALL[$part][2], $parts)));
    }
}
