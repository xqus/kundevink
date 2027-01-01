<?php

namespace App\Support;

/** A page, or several with "*" for anything: "/thanks", "/order/*" or "*receipt*". */
class PathPattern
{
    /** Accepts a pasted address, and gives the path the way we store it: readable and without a slash at the end. */
    public static function normalise(string $value, ?string $host = null): string
    {
        $value = trim($value);
        if (preg_match('~^https?://[^/?#]*(.*)$~is', $value, $match)) {
            $value = $match[1];
        } elseif ($host !== null && preg_match('~^(?:www\.)?'.preg_quote($host, '~').'(?=[/?#]|$)(.*)$~is', $value, $match)) {
            $value = $match[1];
        }
        $decoded = rawurldecode(preg_replace('/[?#].*$/s', '', $value));
        $value = mb_check_encoding($decoded, 'UTF-8') ? $decoded : $value;
        if (! str_starts_with($value, '/') && ! str_starts_with($value, '*')) {
            $value = '/'.$value;
        }

        return rtrim($value, '/') ?: '/';
    }

    /** "/order/*" is every page below /order, and not /order itself. Upper and lower case are the same. */
    public static function matches(string $pattern, string $path): bool
    {
        return preg_match('~^'.str_replace('\*', '.*', preg_quote($pattern, '~')).'$~isuD', $path) === 1;
    }
}
