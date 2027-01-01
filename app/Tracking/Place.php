<?php

namespace App\Tracking;

/** The parts of a page a link or button sits in, outermost first, such as "footer nav". */
class Place
{
    /** Outside all the parts we know. */
    private const NONE = 'utenfor';

    private const LABELS = [
        'header' => 'Topp',
        'nav' => 'Meny',
        'main' => 'Hovedinnhold',
        'aside' => 'Sidefelt',
        'footer' => 'Bunn',
        'dialog' => 'Dialogboks',
    ];

    /** Keeps only names we know. Null means that the hit did not say. */
    public static function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $known = array_intersect(explode(' ', substr($value, 0, 200)), array_keys(self::LABELS));

        return implode(' ', array_unique($known)) ?: self::NONE;
    }

    public static function label(string $place): string
    {
        return $place === self::NONE
            ? 'Utenfor topp, meny, hovedinnhold og bunn'
            : implode(' › ', array_map(fn (string $part) => self::LABELS[$part] ?? $part, explode(' ', $place)));
    }

    /** "<footer> <nav>", for people who know the code of the page. */
    public static function tags(string $place): string
    {
        return $place === self::NONE ? '' : '<'.str_replace(' ', '> <', $place).'>';
    }
}
