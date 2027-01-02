<?php

namespace App\Stats;

use App\Models\Funnel;
use App\Models\FunnelStep;
use App\Models\Site;
use App\Support\PathPattern;
use App\Support\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How many visits reached each step of a funnel. The steps have to come in order within one visit,
 * and anything may happen between them. A visit belongs to one day, so days can be added together.
 */
class FunnelStats
{
    public function __construct(private readonly Site $site, private readonly SiteStats $stats, private readonly Period $period) {}

    /**
     * @return object{steps: Collection<int, object>, started: int, completed: int, rate: float, before: ?float, change: ?array{text: string, up: ?bool}, worst: ?object}
     */
    public function result(Funnel $funnel): object
    {
        $counts = $this->counts($funnel, $this->period);
        $previous = $this->period->previous();
        $before = $previous && $this->canCompare($funnel, $previous) ? $this->counts($funnel, $previous) : null;
        $started = $counts[1] ?? 0;
        $last = $funnel->steps->count();

        $steps = $funnel->steps->map(fn (FunnelStep $step) => (object) [
            'step' => $step,
            ...self::figures($counts, $step->position),
            'before' => $before ? (object) self::figures($before, $step->position) : null,
        ])->values();

        $rate = $started ? ($counts[$last] ?? 0) / $started : 0;
        $rateBefore = ($before[1] ?? 0) > 0 ? ($before[$last] ?? 0) / $before[1] : null;
        $worst = $steps->where('lost', '>', 0)->sortByDesc('lost')->first();

        return (object) [
            'steps' => $steps,
            'started' => $started,
            'completed' => $counts[$last] ?? 0,
            'rate' => $rate,
            'before' => $rateBefore,
            'change' => $rateBefore === null || ! $started || $this->period->isOnlyToday() ? null : Chart::change('share', $rate * 100, $rateBefore * 100),
            'worst' => $worst,
        ];
    }

    /**
     * One step: its visits, their share of those who started, and how many came on from the step before or left there.
     *
     * @param  Collection<int, int>  $counts
     * @return array{visits: int, share: float, kept: ?float, lost: int}
     */
    private static function figures(Collection $counts, int $position): array
    {
        $visits = $counts[$position] ?? 0;
        $started = $counts[1] ?? 0;
        $earlier = $position === 1 ? null : ($counts[$position - 1] ?? 0);

        return [
            'visits' => $visits,
            'share' => $started ? $visits / $started : 0.0,
            'kept' => $earlier ? $visits / $earlier : null,
            'lost' => $earlier === null ? 0 : $earlier - $visits,
        ];
    }

    /**
     * Visits that came all the way through, for small bars. Empty for a single day.
     *
     * @return list<array{label: string, short: string, value: int}>
     */
    public function points(Funnel $funnel): array
    {
        if (in_array($this->period->bucket(), ['hour', 'minutes'], true)) {
            return [];
        }
        $first = $this->stats->usesTotals() ? Carbon::parse($funnel->counted_from, $this->site->timezone) : $this->site->rawSince();
        $start = $this->period->from->copy()->max($first)->min($this->period->to);
        $days = DB::query()->fromSub($this->rows($funnel, $this->stats, $start, $this->period->to), 'rows_')
            ->where('position', $funnel->steps->count())->selectRaw('day, sum(visits) as total')->groupBy('day')->pluck('total', 'day');

        return array_map(fn (array $point) => [
            'label' => $point['label'],
            'short' => $point['short'],
            'value' => collect(range($point['offset'], $point['offset'] + $point['length'] - 1))
                ->sum(fn (int $offset) => (int) ($days[$start->copy()->addDays($offset)->toDateString()] ?? 0)),
        ], $this->period->points($start));
    }

    /** The first day of the funnel, when the period starts earlier and the site has numbers from before it. */
    public function startsLate(Funnel $funnel): ?Carbon
    {
        $first = Carbon::parse($funnel->counted_from, $this->site->timezone);

        return $this->stats->usesTotals() && $first->gt($this->period->from) && $first->gt($this->site->firstDay()) ? $first : null;
    }

    private function canCompare(Funnel $funnel, Period $previous): bool
    {
        $stats = $this->stats->within($previous);

        return $stats->usesTotals()
            ? max($previous->from->toDateString(), $this->site->firstDay()->toDateString()) >= $funnel->counted_from
            : $stats->covers($previous->from);
    }

    /** @return Collection<int, int> visits keyed by the position of the step */
    private function counts(Funnel $funnel, Period $period): Collection
    {
        return DB::query()->fromSub($this->rows($funnel, $this->stats->within($period), $period->from, $period->to), 'rows_')
            ->selectRaw('position, sum(visits) as total')->groupBy('position')
            ->pluck('total', 'position')->map(fn ($total) => (int) $total);
    }

    /** Rows with day, position and visits, from daily totals and raw visits together. */
    private function rows(Funnel $funnel, SiteStats $stats, Carbon $from, Carbon $to): Builder
    {
        $from = $from->toDateString();
        $to = $to->toDateString();
        $raw = max($from, $this->site->rawSince()->toDateString());
        $rolled = $this->site->rolled_through;
        if (! $stats->usesTotals() || ! $rolled) {
            return self::count($this->site, $stats, $funnel, $raw, $to);
        }
        $daily = DB::table('funnel_daily_stats')->where('funnel_id', $funnel->id)->whereBetween('day', [$from, min($to, $rolled)])->select('day', 'position', 'visits');

        return $rolled >= $to ? $daily
            : $daily->unionAll(self::count($this->site, $stats, $funnel, max($raw, Carbon::parse($rolled)->addDay()->toDateString()), $to));
    }

    /** Goes through the raw visits. The steps and their goals must be loaded. */
    public static function count(Site $site, SiteStats $stats, Funnel $funnel, string $from, string $to): Builder
    {
        $paths = $funnel->steps->contains('kind', FunnelStep::PAGE)
            ? DB::table('events')->where(['site_id' => $site->id, 'kind' => 'pageview'])->whereBetween('day', [$from, $to])->distinct()->pluck('path')
            : collect();

        $found = $stats->events([$from, $to])->whereIn('e.kind', ['pageview', 'action', 'repeat'])->select('e.visit_id', 'e.day', 'e.occurred_at', 'e.id');
        $positions = $funnel->steps->pluck('position')->all();
        foreach ($funnel->steps as $step) {
            // The list of pages is one value, since a site can have any number of them.
            $step->kind === FunnelStep::PAGE
                ? $found->selectRaw("(e.kind = 'pageview' and e.path member of (cast(? as json))) as s{$step->position}", [
                    $paths->filter(fn (string $path) => PathPattern::matches($step->pattern(), $path))->values()->toJson(),
                ])
                : $found->selectRaw("(e.kind in ('action', 'repeat') and e.name = ?) as s{$step->position}", [$step->value]);
        }

        // Number what matters in each visit, then find the first match of each step after the one before it.
        // Goals can be added to a visit afterwards, so the time decides and not the id alone.
        $sql = 'with hits as (select visit_id, day, '.implode(', ', array_map(fn (int $p) => "s{$p}", $positions))
            .', row_number() over (partition by day, visit_id order by occurred_at, id) as n'
            ." from ({$found->toSql()}) as found where ".implode(' or ', array_map(fn (int $p) => "s{$p}", $positions)).')'
            .', r1 as (select day, visit_id, min(n) as n from hits where s1 group by day, visit_id)';
        foreach (array_slice($positions, 1) as $p) {
            $earlier = 'r'.($p - 1);
            $sql .= ", r{$p} as (select h.day, h.visit_id, min(h.n) as n from {$earlier} join hits as h"
                ." on h.day = {$earlier}.day and h.visit_id = {$earlier}.visit_id and h.n > {$earlier}.n where h.s{$p} group by h.day, h.visit_id)";
        }
        $sql .= ' '.implode(' union all ', array_map(fn (int $p) => "select day, {$p} as position, count(*) as visits from r{$p} group by day", $positions));

        return DB::query()->fromRaw("({$sql}) as counted", $found->getBindings())->select('day', 'position', 'visits');
    }
}
