<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Tracking\Geo;
use App\Tracking\Meta;
use App\Tracking\Source;
use App\Tracking\UserAgent;
use App\Tracking\VisitorHash;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Jaybizzle\CrawlerDetect\CrawlerDetect;

/**
 * Receives hits from the tracking script. The IP address is used here, in memory, to
 * make the daily visitor hash and look up the place. It is not stored or passed on.
 */
class TrackController extends Controller
{
    private const KINDS = ['visning', 'kundevink', 'hendelse', 'tid'];

    /** Field names in a hit => the short ones from older code, which still works. */
    private const FIELDS = ['site' => 'n', 'url' => 'u', 'referrer' => 'r', 'title' => 't', 'name' => 'e', 'seconds' => 's', 'meta' => 'm'];

    /** What the script counts by itself => the name we store. */
    private const NAMES = ['phone' => 'telefon', 'email' => 'epost', 'form' => 'skjema'];

    public function __invoke(Request $request, Geo $geo, CrawlerDetect $crawlers): Response
    {
        $body = $request->getContent();
        $data = strlen($body) <= 16384 ? self::translate(json_decode($body, true)) : null;
        $kind = self::text($data, 'k', 20);

        if (! is_array($data) || ! in_array($kind, self::KINDS, true)) {
            return response('Ugyldig treff', 422);
        }

        $site = Site::where('public_id', self::text($data, 'n', 16))->first();
        if (! $site) {
            return response('Ukjent nettsted', 404);
        }

        $url = parse_url(self::text($data, 'u', 6000));
        if (! is_array($url) || ! $site->ownsHost($url['host'] ?? '')) {
            return response('Adressen hører ikke til nettstedet', 422);
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || $crawlers->isCrawler($agent)) {
            return response()->noContent();
        }

        $now = now();
        $local = $now->copy()->timezone($site->timezone);
        $visitor = VisitorHash::make($site->id, $local->toDateString(), (string) $request->ip(), $agent);

        if (! RateLimiter::attempt('treff:'.$visitor, 240, fn () => true)) {
            return response('For mange treff', 429);
        }

        DB::table('incoming_hits')->insert([
            'day' => $local->toDateString(),
            'payload' => json_encode([
                'site_id' => $site->id,
                'kind' => $kind,
                'visitor' => $visitor,
                'at' => $now->toDateTimeString(),
                'day' => $local->toDateString(),
                'hour' => $local->hour,
                'path' => self::path($url['path'] ?? '/'),
                'title' => self::text($data, 't', 255),
                'name' => self::text($data, 'e', 100),
                'meta' => Meta::clean($data),
                'seconds' => max(0, min(1800, (int) (is_numeric($data['s'] ?? null) ? $data['s'] : 0))),
                ...$this->origin($data, $url, $site),
                ...UserAgent::parse($agent),
                ...$geo->lookup((string) $request->ip()),
                'language' => self::language((string) $request->header('Accept-Language')),
            ], JSON_THROW_ON_ERROR),
        ]);

        return response()->noContent();
    }

    /** Hits with a type use the full English names. The rest of the class reads the short ones. */
    private static function translate(mixed $data): mixed
    {
        if (! is_array($data) || ! isset($data['type'])) {
            return $data;
        }
        $hit = ['k' => match ($data['type']) {
            'view' => 'visning',
            'time' => 'tid',
            'event' => ($data['lead'] ?? false) === true ? 'kundevink' : 'hendelse',
            default => '',
        }];
        foreach (self::FIELDS as $name => $short) {
            $hit[$short] = $data[$name] ?? null;
        }
        if (is_string($hit['e'])) {
            $hit['e'] = self::NAMES[$hit['e']] ?? $hit['e'];
        }

        return $hit;
    }

    private function origin(array $data, array $url, Site $site): array
    {
        parse_str($url['query'] ?? '', $query);
        $utm = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $key) {
            $utm[$key] = self::text($query, $key, 255);
        }

        $referrer = parse_url(self::text($data, 'r', 500), PHP_URL_HOST) ?: '';
        if ($site->ownsHost($referrer)) {
            $referrer = '';
        }

        return $utm + Source::classify(mb_substr($referrer, 0, 200), $utm['utm_source'], $utm['utm_medium'], isset($query['annonse']));
    }

    /** Readable path without a trailing slash, so "/om" and "/om/" are one page. */
    private static function path(string $path): string
    {
        $decoded = rawurldecode($path);
        $path = self::clean(mb_check_encoding($decoded, 'UTF-8') ? $decoded : $path, 255);

        return rtrim($path, '/') ?: '/';
    }

    private static function language(string $header): string
    {
        // Three letters for some, such as Filipino. "fil" must not be read as "fi".
        $code = preg_match('/^\s*([a-z]{2,3})(?![a-z])/i', $header, $m) ? strtolower($m[1]) : '';

        return match (true) {
            in_array($code, ['nb', 'nn', 'no']) => 'no',
            default => $code,
        };
    }

    private static function text(mixed $data, string $key, int $length): string
    {
        $value = is_array($data) ? ($data[$key] ?? '') : '';

        return is_string($value) ? self::clean($value, $length) : '';
    }

    private static function clean(string $value, int $length): string
    {
        return trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/', ' ', mb_scrub($value)), 0, $length));
    }
}
