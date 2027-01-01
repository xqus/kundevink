<?php

namespace App\Support;

/**
 * The Norwegian names from the first days => the ones we use now. They still arrive in hits from older
 * tracking code, and in links that are out in emails, shared links and saved views. Never used for anything new.
 */
class OlderNames
{
    public const DIMENSIONS = [
        'side' => 'page', 'inngang' => 'entry', 'utgang' => 'exit', 'henviser' => 'referrer', 'kanal' => 'channel',
        'kilde' => 'source', 'kampanje' => 'campaign', 'kundevink' => 'lead', 'hendelse' => 'event', 'by' => 'city',
        'land' => 'country', 'sprak' => 'language', 'enhet' => 'device', 'nettleser' => 'browser',
    ];

    public const KINDS = ['visning' => 'view', 'kundevink' => 'lead', 'hendelse' => 'event', 'tid' => 'time'];

    public const ACTIONS = ['telefon' => 'phone', 'epost' => 'email', 'skjema' => 'form', 'Annet' => 'other'];

    public const META = ['plassering' => 'placement', 'knapp' => 'button'];

    private const CHANNELS = [
        'Direkte' => 'direct', 'E-post' => 'email', 'KI-assistenter' => 'ai', 'Søk' => 'search', 'Sosiale medier' => 'social',
        'Kataloger' => 'directory', 'Annonser' => 'ads', 'Andre nettsteder' => 'website',
    ];

    private const SOURCES = ['Direkte' => 'direct', 'E-post' => 'email'];

    private const DEVICES = ['PC' => 'desktop', 'Mobil' => 'mobile', 'Nettbrett' => 'tablet'];

    private const BROWSERS = ['Facebook-appen' => 'Facebook app', 'Instagram-appen' => 'Instagram app'];

    /** A stored value of a dimension. One that is not older comes back unchanged. */
    public static function value(string $dimension, string $value): string
    {
        if ($dimension === 'meta') {
            [$key, $text] = explode('=', $value, 2) + [1 => null];
            $key = self::META[$key] ?? $key;

            return $text === null ? $value : $key.'='.($key === 'placement' && $text === 'utenfor' ? 'outside' : $text);
        }

        $names = match ($dimension) {
            'lead', 'event' => self::ACTIONS,
            'channel' => self::CHANNELS,
            'referrer' => self::SOURCES,
            'device' => self::DEVICES,
            'browser' => self::BROWSERS,
            default => [],
        };

        return $names[$value] ?? $value;
    }

    /**
     * A waiting hit with today's names. The name comes from the owner's code, which can use the older ones for good.
     *
     * @param  array<string, mixed>  $hit
     * @return array<string, mixed>
     */
    public static function hit(array $hit): array
    {
        $hit['kind'] = self::KINDS[$hit['kind']] ?? $hit['kind'];
        foreach (['name' => 'lead', 'source' => 'referrer', 'channel' => 'channel', 'device' => 'device', 'browser' => 'browser'] as $field => $dimension) {
            $hit[$field] = self::value($dimension, $hit[$field] ?? '');
        }
        $meta = [];
        foreach ($hit['meta'] ?? [] as $key => $text) {
            [$key, $text] = explode('=', self::value('meta', $key.'='.$text), 2);
            $meta[$key] = $text;
        }

        return ['meta' => $meta] + $hit;
    }
}
