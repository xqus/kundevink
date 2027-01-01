<?php

namespace App\Stats;

use App\Models\Site;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the numbers for one site. Finished days come from daily_stats and the rest from
 * the raw visits. A visitor is counted once a day, so daily numbers can be added together.
 *
 * Filters need the raw visits, so filtered numbers only reach as far back as those are kept.
 */
class SiteStats
{
    private const SUMS = ['visitors', 'visits', 'converted', 'pageviews', 'kundevink', 'seconds', 'actions'];

    /** @param array<string, string> $filters dimension => value */
    public function __construct(private readonly Site $site, private readonly array $filters = []) {}

    public static function rawSince(): Carbon
    {
        return local_now()->startOfDay()->subDays(config('kundevink.retention_days') - 1);
    }

    public function covers(Carbon $from): bool
    {
        return $this->filters === [] || $from->toDateString() >= self::rawSince()->toDateString();
    }

    public function totals(Carbon $from, Carbon $to): Totals
    {
        $row = $this->summed($this->source($from, $to, Dimension::TOTAL))->first();

        return Totals::from($row);
    }

    /** @return Collection<string, Totals> keyed by date */
    public function byDay(Carbon $from, Carbon $to): Collection
    {
        return $this->summed($this->source($from, $to, Dimension::TOTAL), 'day')
            ->get()->mapWithKeys(fn ($row) => [$row->day => Totals::from($row)]);
    }

    /** @return Collection<int, Totals> keyed by hour, for one day */
    public function byHour(Carbon $day): Collection
    {
        $range = [$day->toDateString(), $day->toDateString()];
        $visits = $this->visitRows($range, null, 'v.hour');
        $events = $this->events($range)
            ->selectRaw("e.hour as value, sum(e.kind = 'pageview') as pageviews, sum(e.is_kundevink) as kundevink")
            ->groupBy('e.hour')->get()->keyBy('value');

        return $visits->get()->keyBy('value')->union($events)->map(function ($row, $hour) use ($events) {
            $row->pageviews = $events[$hour]->pageviews ?? 0;
            $row->kundevink = $events[$hour]->kundevink ?? 0;

            return Totals::from($row);
        });
    }

    /** @return Collection<int, object> rows with value and the sums, largest first */
    public function top(string $dimension, Carbon $from, Carbon $to, int $limit = 8, ?string $orderBy = null): Collection
    {
        $orderBy ??= Dimension::countsActions($dimension) ? 'actions' : 'visitors';

        return $this->summed($this->source($from, $to, $dimension), 'value')
            ->orderByDesc($orderBy)->orderByDesc('kundevink')->orderBy('value')
            ->having($orderBy, '>', 0)
            ->limit($limit)->get()
            ->each(function ($row) {
                foreach (self::SUMS as $sum) {
                    $row->$sum = (int) $row->$sum;
                }
            });
    }

    /** @return array<string|int, array<string, int>> what kind of kundevink came each day, or hour of a single day */
    public function kundevinkKinds(Carbon $from, Carbon $to, bool $byHour = false): array
    {
        $rows = $byHour
            ? $this->events([$from->toDateString(), $to->toDateString()])->where('e.is_kundevink', true)
                ->selectRaw('e.hour as day, e.name as value, count(*) as actions')->groupBy('e.hour', 'e.name')->get()
            : $this->source($from, $to, 'kundevink')->get();

        $result = [];
        foreach ($rows as $row) {
            $result[$row->day][$row->value] = (int) $row->actions;
        }

        return $result;
    }

    public function liveVisitors(): int
    {
        return DB::table('visits')->where('site_id', $this->site->id)
            ->where('day', '>=', local_now()->subDay()->toDateString())
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->distinct()->count('visitor');
    }

    /** Raw visits that match the filters, newest first. */
    public function visits(Carbon $from, Carbon $to): Builder
    {
        return $this->filteredVisits([$from->toDateString(), $to->toDateString()])->select('v.*')->orderByDesc('v.started_at')->orderByDesc('v.id');
    }

    /** Raw kundevink with the visit they belong to, newest first. */
    public function kundevink(Carbon $from, Carbon $to): Builder
    {
        return $this->events([$from->toDateString(), $to->toDateString()])->where('e.is_kundevink', true)
            ->select('e.id', 'e.day', 'e.visit_id', 'e.occurred_at', 'e.name', 'e.path', 'e.place', 'e.button', 'v.source', 'v.channel', 'v.device', 'v.browser', 'v.system', 'v.city', 'v.country', 'v.entry_path')
            ->orderByDesc('e.occurred_at')->orderByDesc('e.id');
    }

    /** How many of one kind of kundevink came from each part of the page. Only single visits know this, so older days are left out. */
    public function places(string $name, Carbon $from, Carbon $to): Collection
    {
        return $this->actionsBy('place', $name, $from, $to);
    }

    /** How many of one kind of kundevink were sent with each button text. */
    public function buttons(string $name, Carbon $from, Carbon $to): Collection
    {
        return $this->actionsBy('button', $name, $from, $to);
    }

    private function actionsBy(string $column, string $name, Carbon $from, Carbon $to): Collection
    {
        return $this->events([max($from->toDateString(), self::rawSince()->toDateString()), $to->toDateString()])
            ->where('e.is_kundevink', true)->where('e.name', $name)
            ->select("e.{$column}")->selectRaw('count(*) as actions')->groupBy("e.{$column}")
            ->orderByDesc('actions')->orderBy("e.{$column}")->get();
    }

    /** Finished days of one dimension, ready to be saved in daily_stats. */
    public function rollupQuery(string $dimension, string $from, string $to): Builder
    {
        return $this->raw([$from, $to], $dimension);
    }

    /** Rows with day, value and sums, from daily totals and raw visits together. */
    private function source(Carbon $from, Carbon $to, string $dimension): Builder
    {
        $from = $from->toDateString();
        $to = $to->toDateString();
        $rawFrom = max($from, self::rawSince()->toDateString());

        if ($this->filters !== []) {
            return $this->raw([$rawFrom, $to], $dimension);
        }

        $rolled = $this->site->rolled_through;
        $daily = DB::table('daily_stats')
            ->where(['site_id' => $this->site->id, 'dimension' => $dimension])
            ->whereBetween('day', [$from, $rolled ? min($to, $rolled) : '1000-01-01'])
            ->select('day', 'value', ...self::SUMS);

        if ($rolled && $rolled >= $to) {
            return $daily;
        }
        if ($rolled) {
            $rawFrom = max($rawFrom, Carbon::parse($rolled)->addDay()->toDateString());
        }

        return $daily->unionAll($this->raw([$rawFrom, $to], $dimension));
    }

    private function summed(Builder $source, ?string $groupBy = null): Builder
    {
        $sums = implode(', ', array_map(fn ($sum) => "sum({$sum}) as {$sum}", self::SUMS));

        return DB::query()->fromSub($source, 'rows_')
            ->selectRaw(($groupBy ? $groupBy.', ' : '').$sums)
            ->when($groupBy, fn ($query) => $query->groupBy($groupBy));
    }

    private function raw(array $range, string $dimension): Builder
    {
        return match (true) {
            $dimension === Dimension::TOTAL => $this->visitRows($range, 'v.day', "''"),
            isset(Dimension::VISIT[$dimension]) => $this->visitRows($range, 'v.day', 'v.'.Dimension::VISIT[$dimension]),
            $dimension === 'side' => $this->events($range)
                ->selectRaw("e.day, e.path as value,
                    count(distinct if(e.kind = 'pageview', v.visitor, null)) as visitors,
                    count(distinct if(e.kind = 'pageview', v.id, null)) as visits,
                    count(distinct if(e.is_kundevink, v.id, null)) as converted,
                    sum(e.kind = 'pageview') as pageviews, sum(e.is_kundevink) as kundevink, 0 as seconds, 0 as actions")
                ->groupBy('e.day', 'e.path'),
            default => $this->events($range)
                ->where('e.kind', 'action')->where('e.is_kundevink', $dimension === 'kundevink')
                ->selectRaw('e.day, e.name as value, count(distinct v.visitor) as visitors, count(distinct v.id) as visits,
                    0 as converted, 0 as pageviews, 0 as kundevink, 0 as seconds, count(*) as actions')
                ->groupBy('e.day', 'e.name'),
        };
    }

    /** $day and $value are fixed column names from this class, never input. */
    private function visitRows(array $range, ?string $day, string $value): Builder
    {
        return $this->filteredVisits($range)
            ->selectRaw(($day ? "{$day} as day, " : '')."{$value} as value, count(distinct v.visitor) as visitors,
                count(*) as visits, sum(v.kundevink > 0) as converted, sum(v.pageviews) as pageviews,
                sum(v.kundevink) as kundevink, sum(v.seconds) as seconds, 0 as actions")
            ->groupBy(...array_filter([$day, $value === "''" ? null : $value]));
    }

    private function events(array $range): Builder
    {
        return $this->filteredVisits($range)
            ->join('events as e', fn ($join) => $join->on('e.visit_id', '=', 'v.id')->on('e.day', '=', 'v.day'));
    }

    private function filteredVisits(array $range): Builder
    {
        $query = DB::table('visits as v')->where('v.site_id', $this->site->id)->whereBetween('v.day', $range);

        foreach ($this->filters as $dimension => $value) {
            if (isset(Dimension::VISIT[$dimension])) {
                $query->where('v.'.Dimension::VISIT[$dimension], $value);

                continue;
            }
            $query->whereExists(function (Builder $exists) use ($dimension, $value, $range) {
                $exists->selectRaw('1')->from('events as f')
                    ->whereColumn('f.visit_id', 'v.id')->whereColumn('f.day', 'v.day')->whereBetween('f.day', $range);
                $dimension === 'side'
                    ? $exists->where(['f.kind' => 'pageview', 'f.path' => $value])
                    : $exists->where(['f.kind' => 'action', 'f.name' => $value, 'f.is_kundevink' => $dimension === 'kundevink']);
            });
        }

        return $query;
    }
}
