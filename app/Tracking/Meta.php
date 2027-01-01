<?php

namespace App\Tracking;

/**
 * Small named values that can go with any hit, such as plan=Pro. The script fills in where
 * on the page something happened and the text on a submit button. Owners add their own.
 */
class Meta
{
    public const PLACE = 'plassering';

    public const BUTTON = 'knapp';

    private const LABELS = [self::PLACE => 'Hvor på siden', self::BUTTON => 'Tekst på knappen'];

    /** What the script calls the automatic ones => the key we store. */
    private const SENT_AS = ['placement' => self::PLACE, 'button' => self::BUTTON];

    private const MAX_KEYS = 10;

    private const MAX_LENGTH = 100;

    /**
     * Keeps short, plain values. Older code sends the two automatic ones as "p" and "b".
     *
     * @return array<string, string>
     */
    public static function clean(array $hit): array
    {
        $sent = is_array($hit['m'] ?? null) ? $hit['m'] : [];
        $sent += array_filter([self::PLACE => $hit['p'] ?? null, self::BUTTON => $hit['b'] ?? null], is_string(...));

        $meta = [];
        foreach (array_slice($sent, 0, 50, true) as $key => $value) {
            $key = self::key((string) $key);
            $value = $key === self::PLACE ? Place::clean($value) : self::value($value);
            if ($key !== null && $value !== null && count($meta) < self::MAX_KEYS) {
                $meta[$key] = $value;
            }
        }

        return $meta;
    }

    /** "Type bygg" and "type_bygg" are the same key as "type-bygg". Null when it cannot be used. */
    private static function key(string $key): ?string
    {
        $key = preg_replace('/[\s_-]+/u', '-', mb_strtolower(trim(mb_scrub($key))));

        return self::isKey($key) ? self::SENT_AS[$key] ?? $key : null;
    }

    private static function isKey(string $key): bool
    {
        return preg_match('/^\p{L}[\p{L}\p{M}\p{N}-]{0,39}$/uD', $key) === 1;
    }

    /** Email addresses and numbers as long as a phone number, in any digits, could point to a person. They are not kept. */
    private static function value(mixed $value): ?string
    {
        if (is_bool($value)) {
            return $value ? 'ja' : 'nei';
        }
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }
        $text = trim(mb_substr(trim(preg_replace(['/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', '/[\x00-\x20\x7F\p{Z}]+/u'], ['', ' '], mb_scrub((string) $value))), 0, self::MAX_LENGTH));

        return $text === '' || preg_match('/[@＠]|\p{Nd}(?:[ .\/()\p{Pd}]{0,3}\p{Nd}){6}/u', $text) === 1 ? null : $text;
    }

    /** @return array{string, string}|null key and value from "plan=Pro", the form used in addresses and daily_stats */
    public static function split(string $pair): ?array
    {
        [$key, $value] = explode('=', $pair, 2) + [1 => ''];

        return self::isKey($key) ? [$key, $value] : null;
    }

    /** @return array<string, string> from the column in events */
    public static function read(?string $json): array
    {
        return $json === null ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? mb_ucfirst(str_replace('-', ' ', $key));
    }

    public static function text(string $key, string $value): string
    {
        return match ($key) {
            self::PLACE => Place::label($value),
            self::BUTTON => "«{$value}»",
            default => $value,
        };
    }

    /** "Plan: Pro, Hvor på siden: Bunn", for one line of text. */
    public static function summary(?string $json): string
    {
        $meta = self::read($json);

        return implode(', ', array_map(fn ($key) => self::label($key).': '.self::text($key, $meta[$key]), array_keys($meta)));
    }
}
