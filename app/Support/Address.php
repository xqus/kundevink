<?php

namespace App\Support;

use App\Stats\Dimension;

/**
 * The words we use in addresses, and the Norwegian ones from before. Links with the old words are
 * out in emails, shared links and saved views, so they have to be understood for good.
 */
class Address
{
    /** Dimension => its name in addresses. Those with the same name in both are left out. */
    private const DIMENSIONS = [
        'side' => 'page', 'inngang' => 'entry', 'utgang' => 'exit', 'henviser' => 'referrer', 'kanal' => 'channel',
        'kilde' => 'source', 'kampanje' => 'campaign', 'kundevink' => 'lead', 'hendelse' => 'event', 'by' => 'city',
        'land' => 'country', 'sprak' => 'language', 'enhet' => 'device', 'nettleser' => 'browser',
    ];

    /** Stored name of a built-in action => what site owners call it in code, which is also used in addresses. */
    private const ACTIONS = ['telefon' => 'phone', 'epost' => 'email', 'skjema' => 'form'];

    private const META = ['plassering' => 'placement', 'knapp' => 'button'];

    /** Old query key => new key, and old value => new value. */
    private const KEYS = [
        'periode' => ['period', ['time' => 'hour', 'idag' => 'today', 'igar' => 'yesterday', 'maned' => 'month', 'forrige-maned' => 'last-month', '4u' => '4w', 'alt' => 'all']],
        'fra' => ['from', []],
        'til' => ['to', []],
        'mot' => ['compare', ['forrige' => 'previous', 'ifjor' => 'last-year', 'ingen' => 'none']],
        'steg' => ['step', ['dag' => 'day', 'uke' => 'week', 'maned' => 'month', 'ar' => 'year']],
        'ukedager' => ['weekdays', []],
        'tall' => ['metric', ['kundevink' => 'leads', 'besokende' => 'visitors', 'sidevisninger' => 'pageviews', 'besok' => 'visits', 'andel' => 'share', 'tid' => 'time']],
        'rad' => ['row', self::ACTIONS],
        'nokkel' => ['key', self::META],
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

    public static function dimension(string $dimension): string
    {
        return self::DIMENSIONS[$dimension] ?? $dimension;
    }

    /** The dimension a name in an address stands for, or null. */
    public static function readDimension(string $name): ?string
    {
        $dimension = array_flip(self::DIMENSIONS)[$name] ?? $name;

        return Dimension::exists($dimension) && self::dimension($dimension) === $name ? $dimension : null;
    }

    /** A row in a list, such as a page or an action, as it is written in addresses. */
    public static function value(string $dimension, string $value): string
    {
        if ($dimension === 'meta') {
            [$key, $text] = explode('=', $value, 2) + [1 => null];

            return $text === null ? $value : self::metaKey($key).'='.$text;
        }

        return Dimension::countsActions($dimension) ? self::ACTIONS[$value] ?? $value : $value;
    }

    public static function readValue(string $dimension, string $value): string
    {
        if ($dimension === 'meta') {
            [$key, $text] = explode('=', $value, 2) + [1 => null];

            return $text === null ? $value : self::readMetaKey($key).'='.$text;
        }

        return Dimension::countsActions($dimension) ? array_flip(self::ACTIONS)[$value] ?? $value : $value;
    }

    public static function metaKey(string $key): string
    {
        return self::META[$key] ?? $key;
    }

    public static function readMetaKey(string $key): string
    {
        return array_flip(self::META)[$key] ?? $key;
    }

    /**
     * @param  array<string, string>  $filters  dimension => value
     * @return array<string, string> as written in an address
     */
    public static function filters(array $filters): array
    {
        $query = [];
        foreach ($filters as $dimension => $value) {
            $query[self::dimension($dimension)] = self::value($dimension, (string) $value);
        }

        return $query;
    }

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
                    $filters[self::dimension((string) $dimension)] = isset(self::DIMENSIONS[$dimension]) || $dimension === 'meta'
                        ? (is_array($text) ? $text : self::value((string) $dimension, (string) $text)) : $text;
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
                $parts[$i - 1] === 'details' => self::dimension($part),
                default => self::PARTS[$part] ?? $part,
            };
        }

        return implode('/', $parts);
    }
}
