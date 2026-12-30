<?php

namespace App\Tracking;

/** Reads the browser, system and device type. Versions are left out on purpose. */
class UserAgent
{
    private const BROWSERS = [
        'Facebook-appen' => '/FBAN|FBAV/',
        'Instagram-appen' => '/Instagram/',
        'Edge' => '/Edg(e|A|iOS)?\//',
        'Opera' => '/OPR\/|Opera|OPiOS/',
        'Samsung Internet' => '/SamsungBrowser/',
        'Firefox' => '/Firefox|FxiOS/',
        'Chrome' => '/Chrome|CriOS|Chromium/',
        'Safari' => '/Safari/',
    ];

    private const SYSTEMS = [
        'iOS' => '/iPhone|iPad|iPod/',
        'Android' => '/Android/',
        'Windows' => '/Windows/',
        'macOS' => '/Macintosh|Mac OS X/',
        'ChromeOS' => '/CrOS/',
        'Linux' => '/Linux/',
    ];

    /** @return array{device: string, browser: string, system: string} */
    public static function parse(string $agent): array
    {
        $device = match (true) {
            preg_match('/iPad|Tablet|PlayBook/', $agent) === 1,
            str_contains($agent, 'Android') && ! str_contains($agent, 'Mobile') => 'Nettbrett',
            preg_match('/Mobi|iPhone|iPod|Android/', $agent) === 1 => 'Mobil',
            default => 'PC',
        };

        return [
            'device' => $device,
            'browser' => self::first(self::BROWSERS, $agent),
            'system' => self::first(self::SYSTEMS, $agent),
        ];
    }

    private static function first(array $patterns, string $agent): string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $agent)) {
                return $name;
            }
        }

        return '';
    }
}
