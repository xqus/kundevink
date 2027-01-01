<?php

namespace App\Support;

/** Flags and logos from public/ikoner, so that no picture is fetched from others. */
class Symbol
{
    private const BROWSERS = ['Chrome' => 'chrome', 'Safari' => 'safari', 'Firefox' => 'firefox', 'Edge' => 'edge', 'Opera' => 'opera', 'Facebook-appen' => 'facebook', 'Instagram-appen' => 'instagram'];

    private const SYSTEMS = ['iOS' => 'apple', 'macOS' => 'macos', 'Android' => 'android', 'Windows' => 'windows', 'ChromeOS' => 'chrome', 'Linux' => 'linux'];

    private const DEVICES = ['PC' => 'pc', 'Mobil' => 'mobil', 'Nettbrett' => 'nettbrett'];

    /** Which dimensions have pictures. A city has the flag of its country. */
    public static function has(string $dimension): bool
    {
        return in_array($dimension, ['by', 'land', 'enhet', 'nettleser', 'system'], true);
    }

    /** The address of the picture. Cities are asked for by country, as "land". One that is neutral when the value is unknown or has none. */
    public static function url(string $dimension, string $value): string
    {
        $name = match ($dimension) {
            'land' => preg_match('/^[A-Z]{2}$/', $value) && is_file(public_path($flag = 'ikoner/flagg/'.strtolower($value).'.svg')) ? $flag : 'ikoner/ukjent-land.svg',
            'enhet' => 'ikoner/'.(self::DEVICES[$value] ?? 'ukjent-enhet').'.svg',
            'nettleser' => 'ikoner/'.(self::BROWSERS[$value] ?? 'ukjent-nettleser').'.svg',
            'system' => 'ikoner/'.(self::SYSTEMS[$value] ?? 'ukjent-system').'.svg',
        };

        return asset($name);
    }

    /**
     * The flag, browser and system of one visit, with a name for each.
     *
     * @return list<array{url: string, name: string, flag: bool}>
     */
    public static function visit(object $row): array
    {
        $place = implode(', ', array_filter([$row->city, $row->country === '' ? '' : Format::country($row->country)]));

        return [
            ['url' => self::url('land', $row->country), 'name' => $place ?: 'Ukjent sted', 'flag' => true],
            ['url' => self::url('nettleser', $row->browser), 'name' => $row->browser ?: 'Ukjent nettleser', 'flag' => false],
            ['url' => self::url('system', $row->system), 'name' => $row->system ?: 'Ukjent system', 'flag' => false],
        ];
    }
}
