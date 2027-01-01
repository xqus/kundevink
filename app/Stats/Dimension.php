<?php

namespace App\Stats;

/** The ways numbers can be split. The keys are used in addresses and in daily_stats. */
class Dimension
{
    public const TOTAL = 'alt';

    /** Dimensions that belong to a whole visit => column in visits. */
    public const VISIT = [
        'inngang' => 'entry_path',
        'utgang' => 'exit_path',
        'henviser' => 'source',
        'kanal' => 'channel',
        'kilde' => 'utm_source',
        'medium' => 'utm_medium',
        'kampanje' => 'utm_campaign',
        'by' => 'city',
        'land' => 'country',
        'sprak' => 'language',
        'enhet' => 'device',
        'nettleser' => 'browser',
        'system' => 'system',
    ];

    /** Every dimension a person can pick => [column heading, panel tab]. */
    public const LABELS = [
        'side' => ['Side', 'Sider'],
        'inngang' => ['Side', 'Inngang'],
        'utgang' => ['Side', 'Utgang'],
        'henviser' => ['Henviser', 'Henvisere'],
        'kanal' => ['Kanal', 'Kanal'],
        'kilde' => ['Kilde', 'Kilder'],
        'medium' => ['Medium', 'Medier'],
        'kampanje' => ['Kampanje', 'Kampanjer'],
        'kundevink' => ['Type', 'Kundevink'],
        'hendelse' => ['Hendelse', 'Andre hendelser'],
        'meta' => ['Meta', 'Meta'],
        'by' => ['By', 'Byer'],
        'land' => ['Land', 'Land'],
        'sprak' => ['Språk', 'Språk'],
        'enhet' => ['Enhet', 'Enhet'],
        'nettleser' => ['Nettleser', 'Nettleser'],
        'system' => ['System', 'System'],
    ];

    /** The panels on the dashboard, in order. */
    public const PANELS = [
        ['side', 'inngang', 'utgang'],
        ['henviser', 'kanal'],
        ['kilde', 'medium', 'kampanje'],
        ['kundevink', 'hendelse'],
        ['by', 'land', 'sprak'],
        ['enhet', 'nettleser', 'system'],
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
        return in_array($dimension, ['kundevink', 'hendelse'], true);
    }

    public static function label(string $dimension): string
    {
        return match ($dimension) {
            'inngang' => 'Inngangsside',
            'utgang' => 'Utgangsside',
            default => self::LABELS[$dimension][0],
        };
    }
}
