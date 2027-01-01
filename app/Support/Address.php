<?php

namespace App\Support;

/**
 * Turns the Norwegian addresses from before into today's. Links with the old words are out in
 * emails, shared links and saved views, so they have to be understood for good.
 */
class Address
{
    /** Old query key => new key, and old value => new value. */
    private const KEYS = [
        'periode' => ['period', ['time' => 'hour', 'idag' => 'today', 'igar' => 'yesterday', 'maned' => 'month', 'forrige-maned' => 'last-month', '4u' => '4w', 'alt' => 'all']],
        'fra' => ['from', []],
        'til' => ['to', []],
        'mot' => ['compare', ['forrige' => 'previous', 'ifjor' => 'last-year', 'ingen' => 'none']],
        'steg' => ['step', ['dag' => 'day', 'uke' => 'week', 'maned' => 'month', 'ar' => 'year']],
        'ukedager' => ['weekdays', []],
        'tall' => ['metric', ['kundevink' => 'leads', 'besokende' => 'visitors', 'sidevisninger' => 'pageviews', 'besok' => 'visits', 'andel' => 'share', 'tid' => 'time']],
        'rad' => ['row', OlderNames::ACTIONS],
        'nokkel' => ['key', OlderNames::META],
        'sorter' => ['sort', ['kundevink' => 'leads', 'besokende' => 'visitors', 'endring' => 'change', 'navn' => 'name']],
        'etter' => ['after', []],
        'invitasjon' => ['invitation', []],
        'nettsted' => ['site', []],
    ];

    /** First part of an old address => the new one. */
    public const ROOTS = [
        'personvern' => 'privacy', 'statistikk' => 'stats', 'logg-inn' => 'login', 'registrer' => 'register',
        'glemt-passord' => 'forgot-password', 'nytt-passord' => 'reset-password', 'delt' => 'shared', 'avmeld' => 'unsubscribe',
        'oversikt' => 'sites', 'konto' => 'account', 'nettsteder' => 'sites', 'n' => 'sites',
    ];

    /** The parts after the id or secret, which itself is never changed. */
    private const PARTS = [
        'kundevink' => 'leads', 'okter' => 'sessions', 'mandagsmail' => 'weekly-report', 'visning' => 'preview',
        'innstillinger' => 'settings', 'detaljer' => 'details', 'kart' => 'map', 'sokeord' => 'search-terms',
    ];

    /**
     * The query with today's words. One that has them already comes back unchanged.
     *
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    public static function query(array $query): array
    {
        $new = [];
        foreach ($query as $key => $value) {
            if (isset(self::KEYS[$key])) {
                [$key, $values] = self::KEYS[$key];
                $value = is_string($value) ? $values[$value] ?? $value : $value;
            } elseif ($key === 'filter' && is_array($value)) {
                $filters = [];
                foreach ($value as $dimension => $text) {
                    $dimension = OlderNames::DIMENSIONS[$dimension] ?? $dimension;
                    $filters[$dimension] = is_string($text) ? OlderNames::value((string) $dimension, $text) : $text;
                }
                $value = $filters;
            }
            $new[$key] = $value;
        }

        return $new;
    }

    /** The new path for an old one, both without a slash in front. */
    public static function path(string $path): string
    {
        $parts = explode('/', $path);
        if ($parts[0] === 'nettsteder') {
            return ($parts[1] ?? '') === 'nytt' ? 'sites/new' : 'sites';
        }
        foreach ($parts as $i => $part) {
            $parts[$i] = match (true) {
                $i === 0 => self::ROOTS[$part] ?? $part,
                $i === 1 => $part,
                $parts[$i - 1] === 'details' => OlderNames::DIMENSIONS[$part] ?? $part,
                default => self::PARTS[$part] ?? $part,
            };
        }

        return implode('/', $parts);
    }
}
