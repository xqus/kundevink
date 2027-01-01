<?php

namespace App\Stats;

use App\Models\Site;
use App\Support\Format;
use App\Support\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Builds the key figures and the curve on the dashboard. */
class Chart
{
    public const METRICS = [
        'kundevink' => 'Kundevink',
        'besokende' => 'Besøkende',
        'sidevisninger' => 'Sidevisninger',
        'besok' => 'Besøk',
        'andel' => 'Ga et vink',
        'tid' => 'Tid på siden',
    ];

    /** Shown when the pointer rests on a key figure whose name does not say it all. */
    public const HINTS = [
        'kundevink' => 'Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført',
        'besokende' => 'En besøkende telles på nytt hver dag, fordi vi ikke kjenner igjen folk fra dag til dag',
        'andel' => 'Andelen av besøkene som ga minst ett kundevink',
    ];

    public function __construct(private readonly Site $site, private readonly SiteStats $stats, private readonly Period $period) {}

    /**
     * @param  list<string>|null  $only  the key figures to include. Nothing about the others is returned
     * @return array{metrics: array, points: array, compare: ?string, compareRange: ?string}
     */
    public function data(?array $only = null): array
    {
        $chosen = $only === null ? self::METRICS : array_intersect_key(self::METRICS, array_flip($only));
        $previous = $this->period->previous();
        if ($previous && ! $this->stats->within($previous)->covers($previous->from)) {
            $previous = null;
        }

        $now = $this->series($this->period);
        $before = $previous ? $this->series($previous) : null;
        $sum = fn (Collection $series) => $series->reduce(fn (Totals $carry, array $point) => $carry->plus($point['totals']), new Totals);
        $total = $sum($now);
        $totalBefore = $before ? $sum($before) : null;
        // Nothing to compare with before the site was connected.
        if ($totalBefore?->visits === 0) {
            $before = $totalBefore = null;
        }

        $metrics = [];
        foreach ($chosen as $id => $label) {
            $metrics[] = [
                'id' => $id,
                'label' => $label,
                'total' => self::format($id, self::value($id, $total)),
                'previous' => $totalBefore ? self::format($id, self::value($id, $totalBefore)) : null,
                'change' => $totalBefore && ! $this->period->isOnlyToday()
                    ? self::change($id, self::value($id, $total), self::value($id, $totalBefore)) : null,
            ];
        }

        $points = $now->values()->map(function (array $point, int $i) use ($before, $chosen) {
            $earlier = $before?->values()->get($i);
            $values = [];
            // The kundevink tab draws visitors, with the kundevink as dots above.
            foreach (array_keys($chosen) as $id) {
                $draw = $id === 'kundevink' ? 'besokende' : $id;
                $value = $point['future'] ? null : self::value($draw, $point['totals']);
                $old = $earlier ? self::value($draw, $earlier['totals']) : null;
                $values[$id] = [
                    'now' => $value,
                    'before' => $old,
                    'nowText' => $value === null ? '–' : self::format($draw, $value),
                    'beforeText' => $old === null ? null : self::format($draw, $old),
                ];
            }

            return [
                'label' => $point['label'],
                'short' => $point['short'],
                'values' => $values,
            ] + (isset($chosen['kundevink']) ? [
                'kundevink' => $point['totals']->kundevink,
                'detail' => $point['kinds'] ? Format::actions($point['kinds']) : 'Ingen kundevink',
            ] : []);
        });

        return [
            'metrics' => $metrics,
            'points' => $points->all(),
            'compare' => $before ? Period::COMPARISONS[$this->period->comparison] : null,
            'compareRange' => $before ? $previous->range() : null,
        ];
    }

    /**
     * Small bars for one row in a list: visitors, or how many times it happened.
     *
     * @return list<array{label: string, short: string, value: ?int}> the value is null for hours to come
     */
    public function row(string $dimension, string $value): array
    {
        $from = $this->period->from;
        $raw = $this->site->rawSince();
        if ($this->hasHours($this->period)) {
            $totals = $this->stats->rowByHour($dimension, $value, $from, $this->period->to);

            return array_map(fn (array $slot) => [
                'label' => $slot['label'],
                'short' => $slot['short'],
                'value' => $slot['future'] ? null : ($totals[$slot['key']] ?? 0),
            ], $this->slots($this->period));
        }

        // Filtered numbers start where the raw visits do. Empty days before that would be wrong.
        $start = $this->stats->covers($from) ? $from : $raw->copy()->min($this->period->to);
        $totals = $this->stats->rowByDay($dimension, $value, $start, $this->period->to);

        return array_map(fn (array $point) => [
            'label' => $point['label'],
            'short' => $point['short'],
            'value' => collect(self::dates($start, $point))->sum(fn (string $day) => $totals[$day] ?? 0),
        ], $this->period->points($start));
    }

    private function series(Period $period): Collection
    {
        return $this->hasHours($period) ? $this->hours($period) : $this->days($period);
    }

    /** Parts of a day need the raw visits. Older single days have a total, but no hours. */
    private function hasHours(Period $period): bool
    {
        return in_array($this->period->bucket(), ['hour', 'minutes'], true) && $period->from->toDateString() >= $this->site->rawSince()->toDateString();
    }

    /** The points follow the chosen period, so that an earlier one is cut in the same places. */
    private function days(Period $period): Collection
    {
        $totals = $this->stats->byDay($period->from, $period->to);
        $kinds = $this->stats->kundevinkKinds($period->from, $period->to);

        return collect($this->period->points())->map(function (array $point) use ($period, $totals, $kinds) {
            $days = collect(self::dates($period->from, $point));

            return [
                'label' => ucfirst($point['label']),
                'short' => $point['short'],
                'future' => false,
                'totals' => $days->reduce(fn (Totals $carry, string $day) => $carry->plus($totals[$day] ?? new Totals), new Totals),
                'kinds' => $this->addKinds($days->map(fn (string $day) => $kinds[$day] ?? [])),
            ];
        });
    }

    /** @return list<string> the dates one point covers */
    private static function dates(Carbon $from, array $point): array
    {
        return array_map(fn (int $offset) => $from->copy()->addDays($offset)->toDateString(), range($point['offset'], $point['offset'] + $point['length'] - 1));
    }

    private function hours(Period $period): Collection
    {
        $stats = $this->stats->within($period);
        $totals = $stats->byHour($period->from, $period->to);
        $kinds = $stats->kundevinkKinds($period->from, $period->to, byHour: true);

        return collect($this->slots($period))->map(fn (array $slot) => [
            'label' => ucfirst($slot['label']),
            'totals' => $totals[$slot['key']] ?? new Totals,
            'kinds' => $kinds[$slot['key']] ?? [],
        ] + $slot);
    }

    /** @return list<array{key: int, label: string, short: string, future: bool}> the hours of a day, or the minutes of an hour */
    private function slots(Period $period): array
    {
        if ($period->since) {
            return array_map(function (int $slot) use ($period) {
                $start = $period->since->copy()->addMinutes($slot * Period::MINUTES);

                return [
                    'key' => $slot,
                    'label' => 'kl. '.$start->format('H.i').'–'.$start->copy()->addMinutes(Period::MINUTES)->format('H.i'),
                    'short' => $start->format('H.i'),
                    'future' => false,
                ];
            }, range(0, 60 / Period::MINUTES - 1));
        }
        $now = now($this->site->timezone);

        return array_map(fn (int $hour) => [
            'key' => $hour,
            'label' => sprintf('kl. %02d–%02d', $hour, $hour + 1),
            'short' => sprintf('%02d', $hour),
            'future' => $period->from->isSameDay($now) && $hour > $now->hour,
        ], range(0, 23));
    }

    private function addKinds(Collection $days): array
    {
        $sum = [];
        foreach ($days as $kinds) {
            foreach ($kinds as $name => $count) {
                $sum[$name] = ($sum[$name] ?? 0) + $count;
            }
        }

        return $sum;
    }

    private static function value(string $metric, Totals $totals): float
    {
        return match ($metric) {
            'kundevink' => $totals->kundevink,
            'besokende' => $totals->visitors,
            'sidevisninger' => $totals->pageviews,
            'besok' => $totals->visits,
            'andel' => round($totals->rate() * 100, 2),
            'tid' => round($totals->averageSeconds()),
        };
    }

    private static function format(string $metric, float $value): string
    {
        return match ($metric) {
            'andel' => Format::number($value, 1)."\u{00A0}%",
            'tid' => Format::duration($value),
            default => Format::number($value),
        };
    }

    private static function change(string $metric, float $now, float $before): ?array
    {
        $difference = $now - $before;
        if ($metric === 'andel') {
            $text = Format::number(abs($difference), 1).' poeng';
            $same = round(abs($difference), 1) === 0.0;
        } elseif ($before == 0) {
            return null;
        } else {
            $text = Format::percent(abs($difference) / $before);
            $same = round(abs($difference) / $before * 100) === 0.0;
        }

        return $same ? ['text' => 'Uendret', 'up' => null] : ['text' => ($difference > 0 ? '↑ ' : '↓ ').$text, 'up' => $difference > 0];
    }
}
