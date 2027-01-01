<?php

namespace App\Support;

use DateTimeZone;
use IntlDateFormatter;
use IntlException;
use IntlTimeZone;

/** The time zones an owner can choose, and the part of the world each of them belongs to. */
class TimeZones
{
    /** First part of the time zone => its name and a box on the map: west, south, east, north. */
    private const REGIONS = [
        'Europe' => ['Europa', [-25, 34, 45, 71.5]],
        'America' => ['Amerika', [-170, -56, -34, 72]],
        'Asia' => ['Asia', [25, -11, 150, 60]],
        'Africa' => ['Afrika', [-20, -36, 54, 38]],
        'Australia' => ['Oseania', [110, -48, 180, 5]],
        'Pacific' => ['Oseania', [110, -48, 180, 5]],
        'Indian' => ['Afrika', [-20, -36, 54, 38]],
        'Atlantic' => ['Europa', [-25, 34, 45, 71.5]],
        'Arctic' => ['Europa', [-25, 34, 45, 71.5]],
    ];

    private const WORLD = [-170, -56, 180, 78];

    private const GROUPS = ['Europe' => 'Europa', 'America' => 'Amerika', 'Africa' => 'Afrika', 'Australia' => 'Australia', 'Pacific' => 'Stillehavet',
        'Indian' => 'Indiahavet', 'Atlantic' => 'Atlanterhavet', 'Arctic' => 'Arktis', 'Antarctica' => 'Antarktis', 'UTC' => 'Annet'];

    /** @return array<string, array<string, array{string, string}>> region => time zone => city and the older name some browsers use */
    public static function choices(): array
    {
        $choices = [];
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $region = explode('/', $zone)[0];
            $older = IntlTimeZone::getCanonicalID($zone) ?: $zone;
            $choices[self::GROUPS[$region] ?? $region][$zone] = [self::city($zone), $older];
        }

        return $choices;
    }

    private static function city(string $zone): string
    {
        try {
            $name = $zone === 'UTC' ? 'UTC' : (new IntlDateFormatter('nb', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone, null, 'VVV'))->format(0);
        } catch (IntlException) {
            // PHP can know a new zone before the language data does.
            $name = false;
        }

        return is_string($name) ? $name : str_replace('_', ' ', substr($zone, strrpos($zone, '/') + 1));
    }

    /** Country code, or an empty string for zones such as UTC. */
    public static function country(string $zone): string
    {
        $code = (new DateTimeZone($zone))->getLocation()['country_code'] ?? '';

        return preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : '';
    }

    /** @return array<string, list<float>> name => box, from the closest to the whole world */
    public static function mapViews(string $zone): array
    {
        $country = self::country($zone);
        $boxes = json_decode(file_get_contents(resource_path('data/country-boxes.json')), true, flags: JSON_THROW_ON_ERROR);
        $region = self::REGIONS[explode('/', $zone)[0]] ?? null;

        return array_filter([
            Format::country($country) => $boxes[$country] ?? null,
            $region[0] ?? '' => $region[1] ?? null,
            'Verden' => self::WORLD,
        ]);
    }
}
