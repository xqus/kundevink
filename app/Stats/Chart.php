<?php

namespace App\Stats;

use App\Models\Site;
use App\Support\Format;
use App\Support\Period;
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
        'andel' => 'Andelen av besøkene som ga minst ett kundevink',
    ];

    public function __construct(private readonly Site $site, private readonly SiteStats $stats, private readonly Period $period) {}

    /**
     * @param  list<string>|null  $only  the key figures to include. Nothing about the others is returned
     * @return array{metrics: array, points: array, compare: ?string}
     */
    public function data(?array $only = null): array
    {
        $chosen = $only === null ? self::METRICS : array_intersect_key(self::METRICS, array_flip($only));
        $previous = $this->period->previous();
        if ($previous && ! $this->stats->covers($previous->from)) {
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
        $hours = $this->period->bucket() === 'hour' && $from->toDateString() >= $raw->toDateString();
        if ($hours) {
            $totals = $this->stats->rowByHour($dimension, $value, $from);
            $now = now($this->site->timezone);

            return array_map(fn (int $hour) => [
                'label' => sprintf('kl. %02d–%02d', $hour, $hour + 1),
                'short' => sprintf('%02d', $hour),
                'value' => $from->isSameDay($now) && $hour > $now->hour ? null : ($totals[$hour] ?? 0),
            ], range(0, 23));
        }

        // Filtered numbers start where the raw visits do. Empty days before that would be wrong.
        $start = $this->stats->covers($from) ? $from : $raw->copy()->min($this->period->to);
        $totals = $this->stats->rowByDay($dimension, $value, $start, $this->period->to);
        $length = (int) round($start->diffInDays($this->period->to)) + 1;
        $days = collect(range(0, $length - 1))->map(function (int $offset) use ($start, $totals) {
            $day = $start->copy()->addDays($offset)->locale('nb');

            return ['label' => $day->isoFormat('dddd D. MMMM'), 'short' => $day->isoFormat('D. MMM'), 'value' => $totals[$day->toDateString()] ?? 0];
        });

        return ($this->period->bucket() !== 'week' ? $days : $days->chunk(7)->map(fn (Collection $week) => [
            'label' => 'uka fra '.$week->first()['label'],
            'short' => $week->first()['short'],
            'value' => $week->sum('value'),
        ]))->values()->all();
    }

    private function series(Period $period): Collection
    {
        return match ($this->period->bucket()) {
            'hour' => $this->hours($period),
            'day' => $this->days($period),
            'week' => $this->days($period)->values()->chunk(7)->map(fn (Collection $week) => [
                'label' => 'Uka fra '.mb_strtolower($week->first()['label']),
                'short' => $week->first()['short'],
                'future' => false,
                'totals' => $week->reduce(fn (Totals $carry, $day) => $carry->plus($day['totals']), new Totals),
                'kinds' => $this->addKinds($week->pluck('kinds')),
            ])->values(),
        };
    }

    private function days(Period $period): Collection
    {
        $totals = $this->stats->byDay($period->from, $period->to);
        $kinds = $this->stats->kundevinkKinds($period->from, $period->to);

        return collect(range(0, $period->days() - 1))->map(function (int $offset) use ($period, $totals, $kinds) {
            $day = $period->from->copy()->addDays($offset);
            $key = $day->toDateString();

            return [
                'label' => ucfirst($day->locale('nb')->isoFormat('dddd D. MMMM')),
                'short' => $day->locale('nb')->isoFormat('D. MMM'),
                'future' => false,
                'totals' => $totals[$key] ?? new Totals,
                'kinds' => $kinds[$key] ?? [],
            ];
        });
    }

    private function hours(Period $period): Collection
    {
        // Single days older than the raw visits have a total, but no hours.
        if ($period->from->toDateString() < $this->site->rawSince()->toDateString()) {
            return $this->days($period);
        }
        $totals = $this->stats->byHour($period->from);
        $kinds = $this->stats->kundevinkKinds($period->from, $period->to, byHour: true);
        $now = now($this->site->timezone);

        return collect(range(0, 23))->map(fn (int $hour) => [
            'label' => sprintf('Kl. %02d–%02d', $hour, $hour + 1),
            'short' => sprintf('%02d', $hour),
            'future' => $period->from->isSameDay($now) && $hour > $now->hour,
            'totals' => $totals[$hour] ?? new Totals,
            'kinds' => $kinds[$hour] ?? [],
        ]);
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
