<?php

namespace App\Support;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The days a page shows, and the days they are compared with. The last hour is a period too. */
class Period
{
    public const PRESETS = [
        'hour' => 'Siste time',
        'today' => 'I dag',
        'yesterday' => 'I går',
        'month' => 'Denne måneden',
        'last-month' => 'Forrige måned',
        '7d' => 'Siste 7 dager',
        '14d' => 'Siste 14 dager',
        '4w' => 'Siste 4 uker',
        '30d' => 'Siste 30 dager',
        '3m' => 'Siste 3 måneder',
        '6m' => 'Siste 6 måneder',
        '12m' => 'Siste 12 måneder',
        'all' => 'Hele tiden',
    ];

    /** The quick choices as the menu groups them, each with the key that picks it. The last 30 days is not among them, since it is so close to 4 weeks, but links and kept choices still have it. */
    public const GROUPS = [
        ['hour' => 'T', 'today' => 'D', 'yesterday' => 'G'],
        ['month' => 'M', 'last-month' => 'F'],
        ['7d' => 'S', '14d' => 'J', '4w' => 'U'],
        ['3m' => 'K', '6m' => 'H', '12m' => 'A'],
        ['all' => 'E'],
    ];

    /** The key that opens the map over visitors right now. */
    public const LIVE_KEY = 'N';

    public const COMPARISONS = [
        'previous' => 'Forrige periode',
        'last-year' => 'Samme tid i fjor',
        'none' => 'Ikke sammenlign',
    ];

    public const STEPS = ['day' => 'Dag', 'week' => 'Uke', 'month' => 'Måned', 'year' => 'År'];

    /** The last hour is drawn in steps of this many minutes. */
    public const MINUTES = 5;

    private const MAX_DAYS = 731;

    /**
     * @param  ?string  $step  how much time each point in the chart covers, when someone has chosen it
     * @param  ?Carbon  $since  start of the last hour. Null when the period is whole days
     */
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly string $preset = 'custom',
        public readonly string $comparison = 'previous',
        public readonly bool $matchWeekdays = true,
        private readonly ?string $step = null,
        public readonly ?Carbon $since = null,
    ) {}

    public static function fromRequest(Request $request, Site $site): self
    {
        $today = $site->today();
        // Anything can be typed into the address, including lists.
        $text = fn (string $key) => is_string($request->input($key)) ? $request->input($key) : '';
        $preset = $text('period');
        $comparison = isset(self::COMPARISONS[$text('compare')]) ? $text('compare') : 'previous';
        $weekdays = match ($text('weekdays')) {
            '1' => true,
            '0' => false,
            default => $request->user()->match_weekdays ?? true,
        };

        $from = self::date($request->input('from'), $site->timezone);
        $to = self::date($request->input('to'), $site->timezone);
        if (! isset(self::PRESETS[$preset]) && $from && $to) {
            [$from, $to] = $from->lte($to) ? [$from, $to] : [$to, $from];
            $to = $to->min($today);
            $from = $from->min($to)->max($to->copy()->subDays(self::MAX_DAYS - 1));

            return new self($from, $to, 'custom', $comparison, $weekdays, $text('step'));
        }

        $preset = isset(self::PRESETS[$preset]) ? $preset : '4w';
        $since = $preset === 'hour' ? now($site->timezone)->floorMinutes(self::MINUTES)->subMinutes(60 - self::MINUTES) : null;
        $back = fn (int $days) => [$today->copy()->subDays($days - 1), $today];
        $months = fn (int $months) => [$today->copy()->subMonthsNoOverflow($months)->addDay(), $today];
        [$from, $to] = match ($preset) {
            'hour' => [$since->copy()->startOfDay(), $today],
            'today' => $back(1),
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'month' => [$today->copy()->startOfMonth(), $today],
            'last-month' => [$today->copy()->startOfMonth()->subMonth(), $today->copy()->startOfMonth()->subDay()],
            '7d' => $back(7),
            '14d' => $back(14),
            '4w' => $back(28),
            '30d' => $back(30),
            '3m' => $months(3),
            '6m' => $months(6),
            '12m' => $months(12),
            'all' => [$site->firstDay()->min($today), $today],
        };

        return new self($from->copy(), $to->copy(), $preset, $comparison, $weekdays, $text('step'), $since);
    }

    private static function date(mixed $value, string $timezone): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return Carbon::parse($value, $timezone)->startOfDay();
    }

    /** Today where the site belongs. */
    public function today(): Carbon
    {
        return now($this->from->getTimezone())->startOfDay();
    }

    public function days(): int
    {
        return (int) round($this->from->diffInDays($this->to)) + 1;
    }

    /** The end of the hour that starts at $since. */
    public function until(): ?Carbon
    {
        return $this->since?->copy()->addHour();
    }

    /** The days to compare with: always just as many, so the curves can lie on top of each other. */
    public function previous(): ?self
    {
        if (! $this->canCompare() || $this->comparison === 'none') {
            return null;
        }
        if ($this->comparison === 'last-year') {
            return $this->moved(fn (Carbon $time) => $this->matchWeekdays ? $time->subWeeks(52) : $time->subYearNoOverflow());
        }
        if ($this->since) {
            return $this->moved(fn (Carbon $time) => $this->matchWeekdays ? $time->subWeek() : $time->subHour());
        }
        $days = $this->daysBack();

        return $this->moved(fn (Carbon $time) => $time->subDays($this->matchWeekdays ? (int) ceil($days / 7) * 7 : $days));
    }

    /** Nothing comes before all time. */
    public function canCompare(): bool
    {
        return $this->preset !== 'all';
    }

    /** Whole weeks start on the same weekday as the weeks before them, whatever is chosen. */
    public function alwaysMatchesWeekdays(): bool
    {
        return ! $this->since && $this->comparison === 'previous' && $this->daysBack() % 7 === 0;
    }

    /** How far back the previous period starts: a calendar month is compared with the month before, and the two never overlap. */
    private function daysBack(): int
    {
        return $this->isMonth() ? max($this->days(), $this->from->copy()->subMonth()->daysInMonth) : $this->days();
    }

    /** @param callable(Carbon): Carbon $move */
    private function moved(callable $move): self
    {
        $since = $this->since ? $move($this->since->copy()) : null;
        $from = $since ? $since->copy()->startOfDay() : $move($this->from->copy());
        $to = $since ? $since->copy()->addMinutes(59)->startOfDay() : $from->copy()->addDays($this->days() - 1);

        return new self($from, $to, since: $since);
    }

    /** A calendar month, or the part of it that has been. */
    private function isMonth(): bool
    {
        return in_array($this->preset, ['month', 'last-month'], true)
            || ($this->from->day === 1 && $this->to->isSameMonth($this->from) && $this->to->isLastOfMonth());
    }

    /** Query for the same length of time, one step earlier or later. */
    public function step(int $direction): ?array
    {
        if ($this->since || $this->preset === 'all') {
            return null;
        }
        $from = $this->isMonth() ? $this->from->copy()->addMonths($direction) : $this->from->copy()->addDays($direction * $this->days());
        if ($from->gt(now())) {
            return null;
        }
        $to = $this->isMonth() ? $from->copy()->endOfMonth() : $from->copy()->addDays($this->days() - 1);

        return ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    }

    public function label(): string
    {
        return self::PRESETS[$this->preset] ?? $this->range();
    }

    /** The dates, or the clock for a single hour. */
    public function range(): string
    {
        return $this->since
            ? $this->since->copy()->locale('nb')->isoFormat('D. MMM [kl.] HH.mm').'–'.$this->until()->format('H.i')
            : Format::dateRange($this->from, $this->to);
    }

    /** Today is not over, so a full earlier day would be an unfair comparison. */
    public function isOnlyToday(): bool
    {
        return ! $this->since && $this->from->isSameDay($this->to) && $this->to->isSameDay($this->today());
    }

    public function bucket(): string
    {
        return match (true) {
            $this->since !== null => 'minutes',
            $this->days() === 1 => 'hour',
            $this->allows((string) $this->step) => $this->step,
            $this->days() <= 92 => 'day',
            $this->days() <= 731 => 'week',
            default => 'month',
        };
    }

    /** Whether the chart can have one point for each of these: neither too many points nor just one. */
    public function allows(string $step): bool
    {
        $days = $this->since ? 1 : $this->days();

        return match ($step) {
            'day' => $days > 1 && $days <= 366,
            'week' => $days >= 14,
            'month' => $days > 31,
            'year' => $days >= 365,
            default => false,
        };
    }

    /**
     * The points in the chart when each covers one day or more.
     *
     * @param  ?Carbon  $from  a later start than the period's own
     * @return list<array{offset: int, length: int, label: string, short: string}> offset is days after the start
     */
    public function points(?Carbon $from = null): array
    {
        $from ??= $this->from;
        $count = (int) round($from->diffInDays($this->to)) + 1;
        $bucket = $this->bucket();
        $year = $count > 366 ? ' YYYY' : '';
        $points = [];
        for ($offset = 0; $offset < $count; $offset += $length) {
            $day = $from->copy()->addDays($offset)->locale('nb');
            $length = min($count - $offset, match ($bucket) {
                'week' => 7,
                'month' => $day->daysInMonth - $day->day + 1,
                'year' => $day->daysInYear - $day->dayOfYear + 1,
                default => 1,
            });
            [$label, $short] = match ($bucket) {
                'month' => [$day->isoFormat('MMMM YYYY'), $day->isoFormat('MMM YY')],
                'year' => [$day->isoFormat('YYYY'), $day->isoFormat('YYYY')],
                default => [($bucket === 'week' ? 'uka fra ' : '').$day->isoFormat('dddd D. MMMM'.$year), $day->isoFormat('D. MMM'.($year ? ' YY' : ''))],
            };
            $points[] = ['offset' => $offset, 'length' => $length, 'label' => $label, 'short' => $short];
        }

        return $points;
    }
}
