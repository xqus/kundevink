<?php

namespace App\Support;

use App\Tracking\Meta;
use Illuminate\Support\Carbon;

class Format
{
    private const WORDS = ['ingen', 'én', 'to', 'tre', 'fire', 'fem', 'seks', 'sju', 'åtte', 'ni', 'ti', 'elleve', 'tolv'];

    private const COUNTRIES = ['NO' => 'Norge', 'SE' => 'Sverige', 'DK' => 'Danmark', 'FI' => 'Finland', 'IS' => 'Island'];

    /** We see a click on the number or address, not whether anyone called or wrote. */
    private const ACTIONS = [
        'phone' => 'Trykket på telefonnummer', 'email' => 'Trykket på e-post', 'form' => 'Sendte skjema', 'other' => 'Annet',
        // What our own site sends.
        'Logged in' => 'Logget inn', 'Created account' => 'Opprettet konto', 'Joined waiting list' => 'Satte seg på ventelisten',
    ];

    /** Stored values that have a Norwegian word. Other sources and browsers are shown as they are. */
    private const VALUES = [
        'referrer' => ['direct' => 'Direkte', 'email' => 'E-post'],
        'channel' => [
            'direct' => 'Direkte', 'email' => 'E-post', 'ai' => 'KI-assistenter', 'search' => 'Søk', 'social' => 'Sosiale medier',
            'directory' => 'Kataloger', 'ads' => 'Annonser', 'website' => 'Andre nettsteder',
        ],
        'device' => ['desktop' => 'PC', 'mobile' => 'Mobil', 'tablet' => 'Nettbrett'],
        'browser' => ['Facebook app' => 'Facebook-appen', 'Instagram app' => 'Instagram-appen'],
    ];

    /**
     * Words for the name of a session. Changing them gives the sessions we already have new names. The lengths have
     * no common factor, so every pair is used: check that no pair reads badly.
     */
    private const SESSION_FIRST = ['Arctic', 'Cosmic', 'Lunar', 'Solar', 'Copper', 'Coral', 'Breezy', 'Northern', 'Electric', 'Golden', 'Frosty', 'Stellar', 'Autumn', 'Neon', 'Polar', 'Crimson', 'Maple', 'Marble', 'Turbo', 'Midnight'];

    private const SESSION_SECOND = ['Otter', 'Lynx', 'Fox', 'Falcon', 'Badger', 'Puffin', 'Finch', 'Moose', 'Ibex', 'Bison', 'Koala', 'Gecko', 'Dolphin', 'Owl', 'Hare', 'Orca', 'Wolf'];

    /**
     * A name that is easier to remember than a number, such as "Cosmic Otter 12". It is the same in every language,
     * and made from the number only, so it says nothing about the visitor.
     */
    public static function session(int $id): string
    {
        $first = self::SESSION_FIRST[$id % count(self::SESSION_FIRST)];
        $second = self::SESSION_SECOND[$id % count(self::SESSION_SECOND)];

        return "$first $second $id";
    }

    public static function number(int|float $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, ',', "\u{00A0}");
    }

    /** What one point in a chart covers, as in "per uke". */
    public static function step(string $bucket): string
    {
        return ['minutes' => Period::MINUTES.' minutter', 'hour' => 'time', 'day' => 'dag', 'week' => 'uke', 'month' => 'måned', 'year' => 'år'][$bucket];
    }

    public static function percent(float $share, int $decimals = 0): string
    {
        return self::number($share * 100, $decimals)."\u{00A0}%";
    }

    public static function duration(int|float $seconds): string
    {
        $seconds = (int) round($seconds);
        $rest = $seconds % 60;

        return $seconds < 60
            ? "{$rest}\u{00A0}s"
            : intdiv($seconds, 60)."\u{00A0}min".($rest ? " {$rest}\u{00A0}s" : '');
    }

    /** Small numbers as words, for running text. */
    public static function words(int $number): string
    {
        return self::WORDS[$number] ?? self::number($number);
    }

    public static function action(string $name): string
    {
        return self::ACTIONS[$name] ?? $name;
    }

    /** "2 trykket på telefonnummer, 1 sendte skjema" from ['phone' => 2, 'form' => 1]. */
    public static function actions(array $counts): string
    {
        return implode(', ', array_map(function ($name, $count) {
            $label = isset(self::ACTIONS[$name]) ? mb_strtolower(self::ACTIONS[$name]) : "«{$name}»";

            return self::number($count).' '.$label;
        }, array_map('strval', array_keys($counts)), $counts));
    }

    public static function country(string $code): string
    {
        return self::COUNTRIES[$code] ?? (\Locale::getDisplayRegion('-'.$code, 'nb') ?: $code);
    }

    public static function language(string $code): string
    {
        return $code === 'no' ? 'Norsk' : self::capitalise(\Locale::getDisplayLanguage($code, 'nb') ?: $code);
    }

    private static function capitalise(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    /** How a stored value is shown in a panel. */
    public static function value(string $dimension, string $value): string
    {
        return match (true) {
            $value === '' => 'Ukjent',
            in_array($dimension, ['lead', 'event']) => self::action($value),
            $dimension === 'country' => self::country($value),
            $dimension === 'language' => self::language($value),
            $dimension === 'meta' => ($pair = Meta::split($value)) ? Meta::label($pair[0]).': '.Meta::text(...$pair) : $value,
            default => self::VALUES[$dimension][$value] ?? $value,
        };
    }

    /**
     * The stored values whose Norwegian word has this text in it, for those that have a word of their own.
     *
     * @return list<string>
     */
    public static function valuesWith(string $dimension, string $text): array
    {
        $words = in_array($dimension, ['lead', 'event'], true) ? self::ACTIONS : self::VALUES[$dimension] ?? [];

        return array_map(strval(...), array_keys(array_filter($words, fn (string $word) => mb_stripos($word, $text) !== false)));
    }

    public static function dateRange(Carbon $from, Carbon $to): string
    {
        $from = $from->locale('nb');
        $to = $to->locale('nb');

        return match (true) {
            $from->isSameDay($to) => $to->isoFormat('D. MMMM YYYY'),
            $from->isSameMonth($to) => $from->isoFormat('D.').'–'.$to->isoFormat('D. MMMM YYYY'),
            $from->isSameYear($to) => $from->isoFormat('D. MMM').' – '.$to->isoFormat('D. MMM YYYY'),
            default => $from->isoFormat('D. MMM YYYY').' – '.$to->isoFormat('D. MMM YYYY'),
        };
    }
}
