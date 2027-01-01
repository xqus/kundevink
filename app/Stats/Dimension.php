<?php

namespace App\Stats;

/** The ways numbers can be split. The keys are used in addresses and in daily_stats. */
class Dimension
{
    public const TOTAL = 'total';

    /** Dimensions that belong to a whole visit => column in visits. */
    public const VISIT = [
        'entry' => 'entry_path',
        'exit' => 'exit_path',
        'referrer' => 'source',
        'channel' => 'channel',
        'source' => 'utm_source',
        'medium' => 'utm_medium',
        'campaign' => 'utm_campaign',
        'city' => 'city',
        'country' => 'country',
        'language' => 'language',
        'device' => 'device',
        'browser' => 'browser',
        'system' => 'system',
    ];

    /** Every dimension a person can pick => [column heading, panel tab]. */
    public const LABELS = [
        'page' => ['Side', 'Sider'],
        'entry' => ['Side', 'Inngang'],
        'exit' => ['Side', 'Utgang'],
        'referrer' => ['Henviser', 'Henvisere'],
        'channel' => ['Kanal', 'Kanal'],
        'source' => ['Kilde', 'Kilder'],
        'medium' => ['Medium', 'Medier'],
        'campaign' => ['Kampanje', 'Kampanjer'],
        'lead' => ['Type', 'Kundevink'],
        'event' => ['Hendelse', 'Andre hendelser'],
        'meta' => ['Meta', 'Meta'],
        'city' => ['By', 'Byer'],
        'country' => ['Land', 'Land'],
        'language' => ['Språk', 'Språk'],
        'device' => ['Enhet', 'Enhet'],
        'browser' => ['Nettleser', 'Nettleser'],
        'system' => ['System', 'System'],
    ];

    /** The panels on the dashboard, in order. */
    public const PANELS = [
        ['page', 'entry', 'exit'],
        ['referrer', 'channel'],
        ['source', 'medium', 'campaign'],
        ['lead', 'event'],
        ['city', 'country', 'language'],
        ['device', 'browser', 'system'],
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return [self::TOTAL, ...array_keys(self::LABELS)];
    }

    public static function exists(string $dimension): bool
    {
        return isset(self::LABELS[$dimension]);
    }

    /** Actions are counted one by one, not per visitor. */
    public static function countsActions(string $dimension): bool
    {
        return in_array($dimension, ['lead', 'event'], true);
    }

    public static function label(string $dimension): string
    {
        return match ($dimension) {
            'entry' => 'Inngangsside',
            'exit' => 'Utgangsside',
            default => self::LABELS[$dimension][0],
        };
    }
}
