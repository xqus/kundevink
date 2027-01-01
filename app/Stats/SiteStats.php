<?php

namespace App\Stats;

use App\Models\Site;
use App\Tracking\Meta;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the numbers for one site. Finished days come from daily_stats and the rest from
 * the raw visits. A visitor is counted once a day, so daily numbers can be added together.
 *
 * Filters need the raw visits, so filtered numbers only reach as far back as those are kept.
 * A filter picks visits. Filters on kundevink, other events and meta also pick which events to
 * count, so that "Sendte skjema" does not count the phone clicks in the same visit.
 */
class SiteStats
{
    private const SUMS = ['visitors', 'visits', 'converted', 'pageviews', 'kundevink', 'seconds', 'actions'];

    /** @param array<string, string> $filters dimension => value */
    public function __construct(private readonly Site $site, private readonly array $filters = []) {}

    public function covers(Carbon $from): bool
    {
        return $this->filters === [] || $from->toDateString() >= $this->site->rawSince()->toDateString();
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
        [$match, $bindings] = $this->matching('e', true);
        $events = $this->events($range)
            ->selectRaw("e.hour as value, sum(e.kind = 'pageview') as pageviews, sum({$match}) as kundevink", $bindings)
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

        $rows = $this->summed($this->source($from, $to, $dimension), 'value')
            ->orderByDesc($orderBy)->orderByDesc('kundevink')->orderBy('value')
            ->having($orderBy, '>', 0)
            ->limit($limit)->get()
            ->each(function ($row) {
                foreach (self::SUMS as $sum) {
                    $row->$sum = (int) $row->$sum;
                }
            });

        return $dimension === 'by' ? $this->withCountry($rows) : $rows;
    }

    /** Adds the country of each city, for its flag. Where a name exists in several, the one with most visits here. */
    private function withCountry(Collection $rows): Collection
    {
        $cities = $rows->pluck('value')->filter(fn ($city) => $city !== '')->values();
        $countries = $cities->isEmpty() ? collect() : DB::table('visits')->where('site_id', $this->site->id)
            ->where('day', '>=', $this->site->rawSince()->toDateString())->whereIn('city', $cities)->where('country', '!=', '')
            ->selectRaw('city, country')->groupBy('city', 'country')->orderByRaw('count(*)')->pluck('country', 'city');
        // Daily totals live longer than the visits.
        $missing = $cities->reject(fn ($city) => isset($countries[$city]));
        if ($missing->isNotEmpty()) {
            $countries = $countries->union(DB::table('places')->whereIn('city', $missing)->pluck('country', 'city'));
        }

        return $rows->each(fn ($row) => $row->country = $row->value === '' ? '' : ($countries[$row->value] ?? ''));
    }

    /** @return array<string|int, array<string, int>> what kind of kundevink came each day, or hour of a single day */
    public function kundevinkKinds(Carbon $from, Carbon $to, bool $byHour = false): array
    {
        $rows = $byHour
            ? $this->events([$from->toDateString(), $to->toDateString()])->whereRaw(...$this->matching('e', true))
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
        return $this->liveVisits()->distinct()->count('v.visitor');
    }

    /** @return Collection<int, object> city, country, lat, lon, visitors and sessions right now. lat and lon are null when the place is unknown. */
    public function livePlaces(): Collection
    {
        return $this->withPlace($this->liveVisits())
            ->selectRaw('v.city, v.country, p.lat, p.lon, count(distinct v.visitor) as visitors, count(*) as sessions')
            ->groupBy('v.city', 'v.country', 'p.lat', 'p.lon')
            ->orderByRaw('p.lat is null')->orderByDesc('visitors')->orderBy('v.city')->get();
    }

    /** @return Collection<int, object> the sessions behind livePlaces, the latest first */
    public function liveSessions(int $limit = 50): Collection
    {
        return $this->withPlace($this->liveVisits())->orderByDesc('v.last_seen_at')->orderByDesc('v.id')->limit($limit)
            ->get(['v.id as visit_id', 'v.day', 'v.exit_path', 'v.browser', 'v.system', 'v.city', 'v.country', 'p.lat', 'p.lon']);
    }

    /** @return Collection<int, object> page views and actions stored after one event, oldest first */
    public function hitsAfter(int $eventId, int $limit = 40): Collection
    {
        return $this->hits()->where('e.id', '>', $eventId)->limit($limit)->get()->reverse()->values();
    }

    /** @return Collection<int, object> what the sessions right now did last, and every kundevink in them, oldest first */
    public function recentHits(int $limit = 12): Collection
    {
        return $this->hits()->whereIn('e.visit_id', $this->liveSessions()->pluck('visit_id'))->limit(500)->get()
            ->unique(fn ($row) => $row->is_kundevink ? 'event '.$row->id : 'session '.$row->visit_id)
            ->take($limit)->reverse()->values();
    }

    private function hits(): Builder
    {
        $since = $this->site->today()->subDay()->toDateString();

        return $this->withPlace(DB::table('events as e')
            ->join('visits as v', fn ($join) => $join->on('v.id', '=', 'e.visit_id')->on('v.day', '=', 'e.day')))
            ->where('e.site_id', $this->site->id)->where('e.day', '>=', $since)->where('v.day', '>=', $since)
            ->orderByDesc('e.id')
            ->select('e.id', 'e.kind', 'e.name', 'e.is_kundevink', 'e.path', 'e.occurred_at', 'e.visit_id', 'e.day', 'v.browser', 'v.system', 'v.city', 'v.country', 'p.lat', 'p.lon');
    }

    public function lastEventId(): int
    {
        return (int) DB::table('events')->where('site_id', $this->site->id)
            ->where('day', '>=', $this->site->today()->subDay()->toDateString())->max('id');
    }

    private function liveVisits(): Builder
    {
        return DB::table('visits as v')->where('v.site_id', $this->site->id)
            ->where('v.day', '>=', $this->site->today()->subDay()->toDateString())
            ->where('v.last_seen_at', '>=', now()->subMinutes(5));
    }

    private function withPlace(Builder $query): Builder
    {
        return $query->leftJoin('places as p', fn ($join) => $join->on('p.country', '=', 'v.country')->on('p.city', '=', 'v.city'));
    }

    /** Raw visits that match the filters, newest first. */
    public function visits(Carbon $from, Carbon $to): Builder
    {
        return $this->filteredVisits([$from->toDateString(), $to->toDateString()])->select('v.*')->orderByDesc('v.started_at')->orderByDesc('v.id');
    }

    /** Raw kundevink with the visit they belong to, newest first. */
    public function kundevink(Carbon $from, Carbon $to): Builder
    {
        return $this->events([$from->toDateString(), $to->toDateString()])->whereRaw(...$this->matching('e', true))
            ->select('e.id', 'e.day', 'e.visit_id', 'e.occurred_at', 'e.name', 'e.path', 'e.meta', 'v.source', 'v.channel', 'v.device', 'v.browser', 'v.system', 'v.city', 'v.country', 'v.entry_path')
            ->orderByDesc('e.occurred_at')->orderByDesc('e.id');
    }

    /** @return Collection<string, Collection<int, object>> how often each meta value was sent, by key. The automatic keys come first. */
    public function meta(Carbon $from, Carbon $to, string $orderBy = 'visitors'): Collection
    {
        return self::byKey($this->top('meta', $from, $to, 500, $orderBy));
    }

    /**
     * What was sent along with one row in a list, by key: a kind of kundevink, a page, a city and so on.
     *
     * @return Collection<string, Collection<int, object>>
     */
    public function rowMeta(string $dimension, string $value, Carbon $from, Carbon $to): Collection
    {
        $range = [$from->max($this->site->rawSince())->toDateString(), $to->toDateString()];
        $row = new self($this->site, $dimension === 'meta' ? $this->filters : [...$this->filters, $dimension => $value]);
        $actions = Dimension::countsActions($dimension);

        $query = $row->metaRows($range, $actions ? $dimension : null);
        match ($dimension) {
            'side' => $query->where('e.path', $value),
            'meta' => $query->whereRaw(...self::metaIs('e', $value)),
            default => null,
        };

        return self::byKey($row->summed($query, 'value')->orderByDesc($actions ? 'actions' : 'visitors')->orderByDesc('kundevink')->orderBy('value')->limit(200)->get());
    }

    /** @return Collection<string, int> visitors, or actions, for one row in a list, keyed by date */
    public function rowByDay(string $dimension, string $value, Carbon $from, Carbon $to): Collection
    {
        $column = Dimension::countsActions($dimension) ? 'actions' : 'visitors';

        return DB::query()->fromSub($this->source($from, $to, $dimension), 'rows_')->where('value', $value)
            ->selectRaw("day, sum({$column}) as total")->groupBy('day')
            ->pluck('total', 'day')->map(fn ($total) => (int) $total);
    }

    /** @return Collection<int, int> the same for one day, keyed by hour. A visitor counts in every hour with a hit. */
    public function rowByHour(string $dimension, string $value, Carbon $day): Collection
    {
        $row = $dimension === 'meta' ? $this : new self($this->site, [...$this->filters, $dimension => $value]);
        $query = $row->events([$day->toDateString(), $day->toDateString()]);
        match ($dimension) {
            'kundevink', 'hendelse' => $query->whereRaw(...$row->matching('e', $dimension === 'kundevink')),
            'side' => $query->where(['e.kind' => 'pageview', 'e.path' => $value]),
            'meta' => $query->whereRaw(...self::metaIs('e', $value)),
            default => null,
        };

        return $query->selectRaw('e.hour, '.(Dimension::countsActions($dimension) ? 'count(*)' : 'count(distinct v.visitor)').' as total')
            ->groupBy('e.hour')->pluck('total', 'hour')->map(fn ($total) => (int) $total);
    }

    /** @return Collection<string, Collection<int, object>> */
    private static function byKey(Collection $rows): Collection
    {
        return $rows->each(fn ($row) => [$row->key, $row->text] = Meta::split($row->value))
            ->groupBy('key')
            ->sortBy(fn ($rows, $key) => array_search($key, [Meta::BUTTON, Meta::PLACE], true) === false ? 1 : 0);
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
        $rawFrom = max($from, $this->site->rawSince()->toDateString());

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
            $dimension === 'side' => $this->pageRows($range),
            $dimension === 'meta' => $this->metaRows($range),
            default => $this->events($range)
                ->whereRaw(...$this->matching('e', $dimension === 'kundevink'))
                ->selectRaw('e.day, e.name as value, count(distinct v.visitor) as visitors, count(distinct v.id) as visits,
                    0 as converted, 0 as pageviews, 0 as kundevink, 0 as seconds, count(*) as actions')
                ->groupBy('e.day', 'e.name'),
        };
    }

    private function pageRows(array $range): Builder
    {
        [$match, $bindings] = $this->matching('e', true);

        return $this->events($range)
            ->selectRaw("e.day, e.path as value,
                count(distinct if(e.kind = 'pageview', v.visitor, null)) as visitors,
                count(distinct if(e.kind = 'pageview', v.id, null)) as visits,
                count(distinct if({$match}, v.id, null)) as converted,
                sum(e.kind = 'pageview') as pageviews, sum({$match}) as kundevink, 0 as seconds, 0 as actions", [...$bindings, ...$bindings])
            ->groupBy('e.day', 'e.path');
    }

    /** One row for each key and value, as "plan=Pro". $actions is "kundevink" or "hendelse" to count only those. */
    private function metaRows(array $range, ?string $actions = null): Builder
    {
        $value = "concat(m.name, '=', json_unquote(json_extract(e.meta, concat('$.\"', m.name, '\"'))))";
        $query = $this->events($range)
            ->crossJoin(DB::raw("json_table(json_keys(e.meta), '$[*]' columns (name varchar(40) path '$')) as m"))
            ->selectRaw("e.day, {$value} as value, count(distinct v.visitor) as visitors, count(distinct v.id) as visits,
                count(distinct if(e.is_kundevink, v.id, null)) as converted, sum(e.kind = 'pageview') as pageviews,
                sum(e.is_kundevink) as kundevink, 0 as seconds, count(*) as actions")
            ->groupBy('e.day', DB::raw($value));

        return match (true) {
            $actions !== null => $query->whereRaw(...$this->matching('e', $actions === 'kundevink')),
            isset($this->filters['kundevink']) => $query->whereRaw(...$this->matching('e', true)),
            isset($this->filters['hendelse']) => $query->whereRaw(...$this->matching('e', false)),
            isset($this->filters['meta']) => $query->whereRaw(...$this->matchingMeta('e')),
            default => $query,
        };
    }

    /**
     * The kundevink, or the other events, that the filters ask for.
     *
     * @return array{string, list<string>} SQL and bindings
     */
    private function matching(string $table, bool $kundevink): array
    {
        $sql = "{$table}.kind = 'action' and {$table}.is_kundevink = ".(int) $kundevink;
        $bindings = [];
        $name = $this->filters[$kundevink ? 'kundevink' : 'hendelse'] ?? null;
        if ($name !== null) {
            $sql .= " and {$table}.name = ?";
            $bindings[] = $name;
        }
        if (isset($this->filters['meta'])) {
            [$metaSql, $metaBindings] = $this->matchingMeta($table);
            $sql .= " and {$metaSql}";
            $bindings = [...$bindings, ...$metaBindings];
        }

        return ["({$sql})", $bindings];
    }

    /** @return array{string, list<string>} */
    private function matchingMeta(string $table): array
    {
        return self::metaIs($table, $this->filters['meta']);
    }

    /** @return array{string, list<string>} */
    private static function metaIs(string $table, string $value): array
    {
        $pair = Meta::split($value);

        return $pair
            ? ["ifnull(json_unquote(json_extract({$table}.meta, ?)) = ?, 0)", ['$."'.$pair[0].'"', $pair[1]]]
            : ['0', []];
    }

    /** $day and $value are fixed column names from this class, never input. */
    private function visitRows(array $range, ?string $day, string $value): Builder
    {
        $query = $this->filteredVisits($range);
        $kundevink = 'v.kundevink';

        if (isset($this->filters['kundevink']) || isset($this->filters['meta'])) {
            $kundevink = 'ifnull(c.total, 0)';
            $counts = DB::table('events as k')->where('k.site_id', $this->site->id)->whereBetween('k.day', $range)
                ->whereRaw(...$this->matching('k', true))
                ->selectRaw('k.visit_id, k.day, count(*) as total')->groupBy('k.visit_id', 'k.day');
            $query->leftJoinSub($counts, 'c', fn ($join) => $join->on('c.visit_id', '=', 'v.id')->on('c.day', '=', 'v.day'));
        }

        return $query
            ->selectRaw(($day ? "{$day} as day, " : '')."{$value} as value, count(distinct v.visitor) as visitors,
                count(*) as visits, sum({$kundevink} > 0) as converted, sum(v.pageviews) as pageviews,
                sum({$kundevink}) as kundevink, sum(v.seconds) as seconds, 0 as actions")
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
                match ($dimension) {
                    'side' => $exists->where(['f.kind' => 'pageview', 'f.path' => $value]),
                    'meta' => $exists->whereRaw(...$this->matchingMeta('f')),
                    default => $exists->whereRaw(...$this->matching('f', $dimension === 'kundevink')),
                };
            });
        }

        return $query;
    }
}
