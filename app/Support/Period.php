<?php

namespace App\Support;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The days a page shows, and the days they are compared with. The last hour is a period too. */
class Period
{
    public const PRESETS = [
        'time' => 'Siste time',
        'idag' => 'I dag',
        'igar' => 'I går',
        'maned' => 'Denne måneden',
        'forrige-maned' => 'Forrige måned',
        '7d' => 'Siste 7 dager',
        '14d' => 'Siste 14 dager',
        '4u' => 'Siste 4 uker',
        '30d' => 'Siste 30 dager',
        '3m' => 'Siste 3 måneder',
        '6m' => 'Siste 6 måneder',
        '12m' => 'Siste 12 måneder',
        'alt' => 'Hele tiden',
    ];

    /** The quick choices as the menu groups them, each with the key that picks it. */
    public const GROUPS = [
        ['time' => 'T', 'idag' => 'D', 'igar' => 'G'],
        ['maned' => 'M', 'forrige-maned' => 'F'],
        ['7d' => 'S', '14d' => 'J', '4u' => 'U', '30d' => 'R'],
        ['3m' => 'K', '6m' => 'H', '12m' => 'A'],
        ['alt' => 'E'],
    ];

    /** The key that opens the map over visitors right now. */
    public const LIVE_KEY = 'N';

    public const COMPARISONS = [
        'forrige' => 'Forrige periode',
        'ifjor' => 'Samme tid i fjor',
        'ingen' => 'Ikke sammenlign',
    ];

    public const STEPS = ['dag' => 'Dag', 'uke' => 'Uke', 'maned' => 'Måned', 'ar' => 'År'];

    /** The last hour is drawn in steps of this many minutes. */
    public const MINUTES = 5;

    private const BUCKETS = ['dag' => 'day', 'uke' => 'week', 'maned' => 'month', 'ar' => 'year'];

    private const MAX_DAYS = 731;

    /**
     * @param  ?string  $step  how much time each point in the chart covers, when someone has chosen it
     * @param  ?Carbon  $since  start of the last hour. Null when the period is whole days
     */
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly string $preset = 'egen',
        public readonly string $comparison = 'forrige',
        public readonly bool $matchWeekdays = true,
        private readonly ?string $step = null,
        public readonly ?Carbon $since = null,
    ) {}

    public static function fromRequest(Request $request, Site $site): self
    {
        $today = $site->today();
        // Anything can be typed into the address, including lists.
        $text = fn (string $key) => is_string($request->input($key)) ? $request->input($key) : '';
        $preset = $text('periode');
        $comparison = isset(self::COMPARISONS[$text('mot')]) ? $text('mot') : 'forrige';
        $weekdays = match ($text('ukedager')) {
            '1' => true,
            '0' => false,
            default => $request->user()->match_weekdays ?? true,
        };

        $from = self::date($request->input('fra'), $site->timezone);
        $to = self::date($request->input('til'), $site->timezone);
        if (! isset(self::PRESETS[$preset]) && $from && $to) {
            [$from, $to] = $from->lte($to) ? [$from, $to] : [$to, $from];
            $to = $to->min($today);
            $from = $from->min($to)->max($to->copy()->subDays(self::MAX_DAYS - 1));

            return new self($from, $to, 'egen', $comparison, $weekdays, $text('steg'));
        }

        $preset = isset(self::PRESETS[$preset]) ? $preset : '4u';
        $since = $preset === 'time' ? now($site->timezone)->floorMinutes(self::MINUTES)->subMinutes(60 - self::MINUTES) : null;
        $back = fn (int $days) => [$today->copy()->subDays($days - 1), $today];
        $months = fn (int $months) => [$today->copy()->subMonthsNoOverflow($months)->addDay(), $today];
        [$from, $to] = match ($preset) {
            'time' => [$since->copy()->startOfDay(), $today],
            'idag' => $back(1),
            'igar' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'maned' => [$today->copy()->startOfMonth(), $today],
            'forrige-maned' => [$today->copy()->startOfMonth()->subMonth(), $today->copy()->startOfMonth()->subDay()],
            '7d' => $back(7),
            '14d' => $back(14),
            '4u' => $back(28),
            '30d' => $back(30),
            '3m' => $months(3),
            '6m' => $months(6),
            '12m' => $months(12),
            'alt' => [$site->firstDay()->min($today), $today],
        };

        return new self($from->copy(), $to->copy(), $preset, $comparison, $weekdays, $text('steg'), $since);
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
        if (! $this->canCompare() || $this->comparison === 'ingen') {
            return null;
        }
        if ($this->comparison === 'ifjor') {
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
        return $this->preset !== 'alt';
    }

    /** Whole weeks start on the same weekday as the weeks before them, whatever is chosen. */
    public function alwaysMatchesWeekdays(): bool
    {
        return ! $this->since && $this->comparison === 'forrige' && $this->daysBack() % 7 === 0;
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
        return in_array($this->preset, ['maned', 'forrige-maned'], true)
            || ($this->from->day === 1 && $this->to->isSameMonth($this->from) && $this->to->isLastOfMonth());
    }

    /** Query for the same length of time, one step earlier or later. */
    public function step(int $direction): ?array
    {
        if ($this->since || $this->preset === 'alt') {
            return null;
        }
        $from = $this->isMonth() ? $this->from->copy()->addMonths($direction) : $this->from->copy()->addDays($direction * $this->days());
        if ($from->gt(now())) {
            return null;
        }
        $to = $this->isMonth() ? $from->copy()->endOfMonth() : $from->copy()->addDays($this->days() - 1);

        return ['fra' => $from->toDateString(), 'til' => $to->toDateString()];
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
            $this->allows((string) $this->step) => self::BUCKETS[$this->step],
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
            'dag' => $days > 1 && $days <= 366,
            'uke' => $days >= 14,
            'maned' => $days > 31,
            'ar' => $days >= 365,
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
