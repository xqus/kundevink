<?php

namespace App\Support;

use App\Models\Site;
use App\Stats\Dimension;
use Illuminate\Support\Carbon;

/** What someone last chose to look at, kept on the user and used on every site. Filters are never kept: a forgotten one makes the numbers look wrong. */
class ViewChoices
{
    /** What the dashboard shows when nothing has been chosen. */
    public const DEFAULTS = ['period' => '4w', 'compare' => 'previous', 'metric' => 'leads'];

    /**
     * @param  array<string, mixed>  $kept
     * @param  array<string, string|null>  $new  validated
     * @return array<string, mixed>
     */
    public static function merge(array $kept, array $new): array
    {
        // A step belongs to the period it was chosen for.
        if (isset($new['period'])) {
            unset($kept['dates']);
            $kept['period'] = ['period' => $new['period'], 'step' => $new['step'] ?? null];
        } elseif (isset($new['from'], $new['to'])) {
            $kept['dates'] = ['from' => $new['from'], 'to' => $new['to'], 'step' => $new['step'] ?? null, 'chosen_at' => now()->timestamp];
        }
        foreach ($new['tabs'] ?? [] as $tab) {
            $panel = collect(Dimension::PANELS)->first(fn (array $dimensions) => in_array($tab, $dimensions, true));
            $kept['tabs'][$panel[0]] = $tab;
        }

        return array_intersect_key($new, array_flip(['compare', 'metric', 'style'])) + $kept;
    }

    /**
     * The kept choices an address says nothing about. What is in the address always wins.
     *
     * @param  array<string, mixed>  $kept
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function missing(array $kept, array $query, Site $site): array
    {
        $choices = array_intersect_key($kept, ['compare' => true, 'metric' => true]);
        if (! array_intersect_key($query, ['period' => true, 'from' => true, 'to' => true])) {
            $choices += self::dates($kept, $site) ?? $kept['period'] ?? [];
        }

        return array_diff_key(array_filter($choices, is_string(...)), $query);
    }

    /**
     * Own dates last for the day they were chosen. After that they would only be old numbers.
     *
     * @param  array<string, mixed>  $kept
     * @return ?array<string, ?string>
     */
    private static function dates(array $kept, Site $site): ?array
    {
        $dates = $kept['dates'] ?? null;
        if (! $dates || ! Carbon::createFromTimestamp($dates['chosen_at'], $site->timezone)->isSameDay($site->today())) {
            return null;
        }

        return ['from' => $dates['from'], 'to' => $dates['to'], 'step' => $dates['step']];
    }

    /**
     * The address of a saved view. It says everything, so that the kept choices do not change what was saved.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public static function complete(array $query): array
    {
        return $query + array_diff_key(self::DEFAULTS, isset($query['from']) ? ['period' => true] : []);
    }
}
