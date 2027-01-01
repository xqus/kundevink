<?php

namespace App\Support;

/** Flags and logos from public/icons, so that no picture is fetched from others. */
class Symbol
{
    private const BROWSERS = ['Chrome' => 'chrome', 'Safari' => 'safari', 'Firefox' => 'firefox', 'Edge' => 'edge', 'Opera' => 'opera', 'Facebook app' => 'facebook', 'Instagram app' => 'instagram'];

    private const SYSTEMS = ['iOS' => 'apple', 'macOS' => 'macos', 'Android' => 'android', 'Windows' => 'windows', 'ChromeOS' => 'chrome', 'Linux' => 'linux'];

    private const DEVICES = ['desktop' => 'pc', 'mobile' => 'mobile', 'tablet' => 'tablet'];

    /** Which dimensions have pictures. A city has the flag of its country. */
    public static function has(string $dimension): bool
    {
        return in_array($dimension, ['city', 'country', 'device', 'browser', 'system'], true);
    }

    /** The address of the picture. Cities are asked for by country, as "country". One that is neutral when the value is unknown or has none. */
    public static function url(string $dimension, string $value): string
    {
        $name = match ($dimension) {
            'country' => preg_match('/^[A-Z]{2}$/', $value) && is_file(public_path($flag = 'icons/flags/'.strtolower($value).'.svg')) ? $flag : 'icons/unknown-country.svg',
            'device' => 'icons/'.(self::DEVICES[$value] ?? 'unknown-device').'.svg',
            'browser' => 'icons/'.(self::BROWSERS[$value] ?? 'unknown-browser').'.svg',
            'system' => 'icons/'.(self::SYSTEMS[$value] ?? 'unknown-system').'.svg',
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
            ['url' => self::url('country', $row->country), 'name' => $place ?: 'Ukjent sted', 'flag' => true],
            ['url' => self::url('browser', $row->browser), 'name' => $row->browser === '' ? 'Ukjent nettleser' : Format::value('browser', $row->browser), 'flag' => false],
            ['url' => self::url('system', $row->system), 'name' => $row->system ?: 'Ukjent system', 'flag' => false],
        ];
    }
}
