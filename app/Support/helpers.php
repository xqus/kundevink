<?php

use App\Support\Format;
use Illuminate\Support\Carbon;

/** The current time where the customers are. */
function local_now(): Carbon
{
    return now(config('kundevink.timezone'));
}

/** ASCII form of a host name, so that "blåbær.no" matches what browsers send. */
function idn_or_self(string $host): string
{
    if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $host)) {
        return idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $host;
    }

    return $host;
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
