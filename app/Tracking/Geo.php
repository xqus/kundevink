<?php

namespace App\Tracking;

use MaxMind\Db\Reader;
use Throwable;

/** Looks up country and city on this server. The address is never sent anywhere. */
class Geo
{
    private ?Reader $reader = null;

    private bool $opened = false;

    /** @return array{country: string, city: string, spot: array{float, float}|null} the spot is where the city is, to about ten kilometres */
    public function lookup(string $ip): array
    {
        $record = null;
        try {
            $record = $this->reader()?->get($ip);
        } catch (Throwable) {
            // A bad address or a damaged file must not stop the hit.
        }

        $city = self::cleanCity((string) ($record['city']['names']['no'] ?? $record['city']['names']['en'] ?? ''));
        $location = $record['location'] ?? [];

        return [
            'country' => (string) ($record['country']['iso_code'] ?? ''),
            'city' => $city,
            'spot' => $city !== '' && isset($location['latitude'], $location['longitude'])
                ? [round($location['latitude'], 1), round($location['longitude'], 1)]
                : null,
        ];
    }

    private function reader(): ?Reader
    {
        if (! $this->opened) {
            $this->opened = true;
            $path = config('kundevink.geo_database');
            $this->reader = is_file($path) ? new Reader($path) : null;
        }

        return $this->reader;
    }

    /** DB-IP writes districts in brackets: "Bergen (Årstad)". */
    private static function cleanCity(string $city): string
    {
        return mb_substr(trim(preg_replace('/\s*\(.*\)$/', '', $city)), 0, 255);
    }
}
