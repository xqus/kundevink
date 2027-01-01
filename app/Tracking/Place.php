<?php

namespace App\Tracking;

/** The parts of a page a link or button sits in, outermost first, such as "footer nav". */
class Place
{
    public const LABELS = [
        'header' => 'Topp',
        'nav' => 'Meny',
        'main' => 'Hovedinnhold',
        'aside' => 'Sidefelt',
        'footer' => 'Bunn',
        'dialog' => 'Dialogboks',
    ];

    /** Keeps only names we know. Null means that the hit did not say, and "" that it was outside all of them. */
    public static function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $known = array_intersect(explode(' ', substr($value, 0, 200)), array_keys(self::LABELS));

        return implode(' ', array_slice(array_values(array_unique($known)), 0, 6));
    }

    public static function label(string $place): string
    {
        return $place === ''
            ? 'Utenfor topp, meny, hovedinnhold og bunn'
            : implode(' › ', array_map(fn (string $part) => self::LABELS[$part] ?? $part, explode(' ', $place)));
    }

    /** "<footer> <nav>", for people who know the code of the page. */
    public static function tags(string $place): string
    {
        return $place === '' ? '' : '<'.str_replace(' ', '> <', $place).'>';
    }
}
