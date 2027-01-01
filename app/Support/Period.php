<?php

namespace App\Support;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The days a page shows, and the days they are compared with. */
class Period
{
    public const PRESETS = [
        'idag' => 'I dag',
        'igar' => 'I går',
        '7d' => 'Siste 7 dager',
        '4u' => 'Siste 4 uker',
        '3m' => 'Siste 3 måneder',
        '12m' => 'Siste 12 måneder',
    ];

    public const COMPARISONS = [
        'forrige' => 'Forrige periode',
        'ifjor' => 'Samme tid i fjor',
        'ingen' => 'Ikke sammenlign',
    ];

    private const MAX_DAYS = 731;

    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly string $preset = 'egen',
        public readonly string $comparison = 'forrige',
    ) {}

    public static function fromRequest(Request $request, Site $site): self
    {
        $today = $site->today();
        // Anything can be typed into the address, including lists.
        $preset = is_string($request->input('periode')) ? $request->input('periode') : '';
        $comparison = is_string($request->input('mot')) ? $request->input('mot') : '';
        $comparison = isset(self::COMPARISONS[$comparison]) ? $comparison : 'forrige';

        $from = self::date($request->input('fra'), $site->timezone);
        $to = self::date($request->input('til'), $site->timezone);
        if (! isset(self::PRESETS[$preset]) && $from && $to) {
            [$from, $to] = $from->lte($to) ? [$from, $to] : [$to, $from];
            $to = $to->min($today);
            $from = $from->min($to)->max($to->copy()->subDays(self::MAX_DAYS - 1));

            return new self($from, $to, 'egen', $comparison);
        }

        $preset = isset(self::PRESETS[$preset]) ? $preset : '4u';
        [$from, $to] = match ($preset) {
            'idag' => [$today, $today],
            'igar' => [$today->copy()->subDay(), $today->copy()->subDay()],
            '7d' => [$today->copy()->subDays(6), $today],
            '4u' => [$today->copy()->subDays(27), $today],
            '3m' => [$today->copy()->subMonthsNoOverflow(3)->addDay(), $today],
            '12m' => [$today->copy()->subMonthsNoOverflow(12)->addDay(), $today],
        };

        return new self($from->copy(), $to->copy(), $preset, $comparison);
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

    public function previous(): ?self
    {
        return match ($this->comparison) {
            'ingen' => null,
            // 52 weeks back keeps Mondays next to Mondays.
            'ifjor' => new self($this->from->copy()->subWeeks(52), $this->to->copy()->subWeeks(52)),
            default => new self($this->from->copy()->subDays($this->days()), $this->from->copy()->subDay()),
        };
    }

    /** Query for the same length of time, one step earlier or later. */
    public function step(int $direction): ?array
    {
        $from = $this->from->copy()->addDays($direction * $this->days());
        if ($from->gt(now())) {
            return null;
        }

        return ['fra' => $from->toDateString(), 'til' => $from->copy()->addDays($this->days() - 1)->toDateString()];
    }

    public function label(): string
    {
        return self::PRESETS[$this->preset] ?? Format::dateRange($this->from, $this->to);
    }

    /** Today is not over, so a full earlier day would be an unfair comparison. */
    public function isOnlyToday(): bool
    {
        return $this->from->isSameDay($this->to) && $this->to->isSameDay($this->today());
    }

    public function bucket(): string
    {
        return match (true) {
            $this->days() === 1 => 'hour',
            $this->days() <= 92 => 'day',
            default => 'week',
        };
    }
}
