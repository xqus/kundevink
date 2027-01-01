<?php

use App\Support\Format;

/** ASCII form of a host name, so that "blåbær.no" matches what browsers send. */
function idn_or_self(string $host): string
{
    if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $host)) {
        return idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $host;
    }

    return $host;
}

/** The opposite of idn_or_self, for showing. */
function readable_host(string $host): string
{
    return str_contains($host, 'xn--') ? (idn_to_utf8($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $host) : $host;
}

function tall(int|float $number, int $decimals = 0): string
{
    return Format::number($number, $decimals);
}

/**
 * This page's address with some of the query changed. Null removes a key.
 *
 * @param  array<string, mixed>  $changes
 */
function view_url(array $changes = []): string
{
    $query = request()->query();
    unset($query['page']);
    // Laravel reads an empty filter as null, and null would fall out of the address.
    if (is_array($query['filter'] ?? null)) {
        $query['filter'] = array_map(fn ($value) => $value ?? '', $query['filter']);
    }
    $query = array_filter(array_merge($query, $changes), fn ($value) => $value !== null && $value !== []);

    return url()->current().($query ? '?'.http_build_query($query) : '');
}

if (! function_exists('canonical')) {
    /** The one address a public page should be found at: always on the host in APP_URL, without a query. */
    function canonical(string $url): string
    {
        return rtrim((string) config('app.url'), '/').rtrim((string) parse_url($url, PHP_URL_PATH), '/');
    }
}
