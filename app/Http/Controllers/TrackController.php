<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\OlderNames;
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
    private const KINDS = ['view', 'lead', 'event', 'time'];

    /** Field names in a hit => the short ones from older code, which still works. */
    private const OLDER_FIELDS = ['site' => 'n', 'kind' => 'k', 'url' => 'u', 'referrer' => 'r', 'title' => 't', 'name' => 'e', 'seconds' => 's', 'meta' => 'm'];

    public function __invoke(Request $request, Geo $geo, CrawlerDetect $crawlers): Response
    {
        $body = $request->getContent();
        $data = strlen($body) <= 16384 ? self::translate(json_decode($body, true)) : null;
        $kind = self::text($data, 'kind', 20);

        if (! is_array($data) || ! in_array($kind, self::KINDS, true)) {
            return response('Invalid hit', 422);
        }

        $site = Site::where('public_id', self::text($data, 'site', 16))->first();
        if (! $site) {
            return response('Unknown site', 404);
        }

        $url = parse_url(self::text($data, 'url', 6000));
        if (! is_array($url) || ! $site->ownsHost($url['host'] ?? '')) {
            return response('The address does not belong to the site', 422);
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || $crawlers->isCrawler($agent)) {
            return response()->noContent();
        }

        $now = now();
        $local = $now->copy()->timezone($site->timezone);
        $visitor = VisitorHash::make($site->id, $local->toDateString(), (string) $request->ip(), $agent);

        if (! RateLimiter::attempt('hits:'.$visitor, 240, fn () => true)) {
            return response('Too many hits', 429);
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
                'title' => self::text($data, 'title', 255),
                'name' => self::text($data, 'name', 100),
                'meta' => Meta::clean($data['meta'] ?? null),
                'seconds' => max(0, min(1800, (int) (is_numeric($data['seconds'] ?? null) ? $data['seconds'] : 0))),
                ...$this->origin($data, $url, $site),
                ...UserAgent::parse($agent),
                ...$geo->lookup((string) $request->ip()),
                'language' => self::language((string) $request->header('Accept-Language')),
            ], JSON_THROW_ON_ERROR),
        ]);

        return response()->noContent();
    }

    /** Every hit with the same field names, also those from older code, which have no type. */
    private static function translate(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }
        if (isset($data['type'])) {
            return ['kind' => $data['type'] === 'event' && ($data['lead'] ?? false) === true ? 'lead' : ($data['type'] === 'lead' ? '' : $data['type'])] + $data;
        }
        $hit = array_map(fn (string $short): mixed => $data[$short] ?? null, self::OLDER_FIELDS);
        if (is_string($hit['kind'])) {
            $hit['kind'] = OlderNames::KINDS[$hit['kind']] ?? '';
        }
        $hit['meta'] = array_filter(['placement' => $data['p'] ?? null, 'button' => $data['b'] ?? null], is_string(...));
        // What was sent as meta wins, whatever it is called.
        foreach (is_array($data['m'] ?? null) ? $data['m'] : [] as $key => $value) {
            $hit['meta'][OlderNames::META[$key] ?? $key] = $value;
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

        $referrer = parse_url(self::text($data, 'referrer', 500), PHP_URL_HOST) ?: '';
        if ($site->ownsHost($referrer)) {
            $referrer = '';
        }

        return $utm + Source::classify(mb_substr($referrer, 0, 200), $utm['utm_source'], $utm['utm_medium'], isset($query['ad']) || isset($query['annonse']));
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
