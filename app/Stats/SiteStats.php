<?php

namespace App\Stats;

use App\Models\Site;
use App\Support\Period;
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
 * A filter picks visits. Filters on leads, other events and meta also pick which events to
 * count, so that "Sendte skjema" does not count the phone clicks in the same visit.
 */
class SiteStats
{
    private const SUMS = ['visitors', 'visits', 'converted', 'pageviews', 'leads', 'seconds', 'actions'];

    /** @var list<Filter> */
    private readonly array $filters;

    /** @param array<array-key, string|array<string, string>|Filter> $filters as in an address, dimension => value, or ready made */
    public function __construct(private readonly Site $site, array $filters = [], private readonly ?Carbon $since = null, private readonly ?Carbon $until = null)
    {
        $this->filters = array_map(
            fn (string|int $dimension, string|array|Filter $filter) => $filter instanceof Filter ? $filter : Filter::from((string) $dimension, $filter),
            array_keys($filters), array_values($filters),
        );
    }

    /** The same numbers for the hour a period covers. Whole days need no limit here. */
    public function within(Period $period): self
    {
        return new self($this->site, $this->filters, $period->since, $period->until());
    }

    /** @param array<array-key, string|array<string, string>|Filter> $filters */
    public function filtered(array $filters): self
    {
        return new self($this->site, $filters, $this->since, $this->until);
    }

    /** Daily totals hold whole days for everyone. */
    public function usesTotals(): bool
    {
        return $this->filters === [] && ! $this->since;
    }

    public function covers(Carbon $from): bool
    {
        return $this->usesTotals() || $from->toDateString() >= $this->site->rawSince()->toDateString();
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

    /** @return Collection<int, Totals> keyed by hour for one day, or by part of the hour */
    public function byHour(Carbon $from, Carbon $to): Collection
    {
        $range = [$from->toDateString(), $to->toDateString()];
        $slot = $this->slot('e.hour', 'e.occurred_at');
        $visits = $this->visitRows($range, null, $this->slot('v.hour', 'v.started_at'));
        [$match, $bindings] = $this->matching('e', true);
        $events = $this->events($range)
            ->selectRaw("{$slot} as value, sum(e.kind = 'pageview') as pageviews, sum({$match}) as leads", $bindings)
            ->groupBy(DB::raw($slot))->get()->keyBy('value');

        return $visits->get()->keyBy('value')->union($events)->map(function ($row, $hour) use ($events) {
            $row->pageviews = $events[$hour]->pageviews ?? 0;
            $row->leads = $events[$hour]->leads ?? 0;

            return Totals::from($row);
        });
    }

    /** SQL for the hour, or for which part of the hour. What began before the hour counts in its first part. */
    private function slot(string $hour, string $time): string
    {
        return $this->since
            ? "greatest(0, floor(timestampdiff(second, '{$this->since->copy()->utc()->toDateTimeString()}', {$time}) / ".(60 * Period::MINUTES).'))'
            : $hour;
    }

    /** @return Collection<int, object> rows with value and the sums, largest first */
    public function top(string $dimension, Carbon $from, Carbon $to, int $limit = 8, ?string $orderBy = null): Collection
    {
        $orderBy ??= Dimension::countsActions($dimension) ? 'actions' : 'visitors';

        $rows = $this->summed($this->source($from, $to, $dimension), 'value')
            ->orderByDesc($orderBy)->orderByDesc('leads')->orderBy('value')
            ->having($orderBy, '>', 0)
            ->limit($limit)->get()
            ->each(function ($row) {
                foreach (self::SUMS as $sum) {
                    $row->$sum = (int) $row->$sum;
                }
            });

        return $dimension === 'city' ? $this->withCountry($rows) : $rows;
    }

    /** @return Collection<int, object> the cities in one country, as from top(). The value is empty for visits where only the country is known. */
    public function cities(string $country, Carbon $from, Carbon $to, int $limit = 500): Collection
    {
        return $this->summed($this->source($from, $to, Dimension::PLACE), 'value')
            ->whereRaw("substring_index(value, '/', 1) = ?", [$country])
            ->having('visitors', '>', 0)
            ->orderByDesc('visitors')->orderByDesc('leads')->orderBy('value')
            ->limit($limit)->get()
            ->each(fn (object $row) => $row->value = explode('/', $row->value, 2)[1]);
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

    /** @return array<string|int, array<string, int>> what kind of lead came each day, or hour of a single day */
    public function leadKinds(Carbon $from, Carbon $to, bool $byHour = false): array
    {
        $slot = $this->slot('e.hour', 'e.occurred_at');
        $rows = $byHour
            ? $this->events([$from->toDateString(), $to->toDateString()])->whereRaw(...$this->matching('e', true))
                ->selectRaw("{$slot} as day, e.name as value, count(*) as actions")->groupBy(DB::raw($slot), 'e.name')->get()
            : $this->source($from, $to, 'lead')->get();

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

    /** @return Collection<int, object> page views and actions stored after one event, oldest first. A new goal stores actions for old visits, which are left out. */
    public function hitsAfter(int $eventId, int $limit = 40): Collection
    {
        return $this->hits()->where('e.id', '>', $eventId)->where('e.occurred_at', '>=', now()->subMinutes(10))->limit($limit)->get()->reverse()->values();
    }

    /** @return Collection<int, object> what the sessions right now did last, and every lead in them, oldest first */
    public function recentHits(int $limit = 12): Collection
    {
        return $this->hits()->whereIn('e.visit_id', $this->liveSessions()->pluck('visit_id'))->limit(500)->get()
            ->unique(fn ($row) => $row->is_lead ? 'event '.$row->id : 'session '.$row->visit_id)
            ->take($limit)->reverse()->values();
    }

    private function hits(): Builder
    {
        $since = $this->site->today()->subDay()->toDateString();

        return $this->withPlace(DB::table('events as e')
            ->join('visits as v', fn ($join) => $join->on('v.id', '=', 'e.visit_id')->on('v.day', '=', 'e.day')))
            ->where('e.site_id', $this->site->id)->where('e.day', '>=', $since)->where('v.day', '>=', $since)->where('e.kind', '!=', 'repeat')
            ->orderByDesc('e.id')
            ->select('e.id', 'e.kind', 'e.name', 'e.is_lead', 'e.path', 'e.occurred_at', 'e.visit_id', 'e.day', 'v.browser', 'v.system', 'v.city', 'v.country', 'p.lat', 'p.lon');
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

    /** Raw leads with the visit they belong to, newest first. */
    public function leads(Carbon $from, Carbon $to): Builder
    {
        return $this->events([$from->toDateString(), $to->toDateString()])->whereRaw(...$this->matching('e', true))
            ->select('e.id', 'e.day', 'e.visit_id', 'e.occurred_at', 'e.name', 'e.path', 'e.meta', 'v.source', 'v.channel', 'v.device', 'v.browser', 'v.system', 'v.city', 'v.country', 'v.entry_path')
            ->orderByDesc('e.occurred_at')->orderByDesc('e.id');
    }

    /** The first time in each visit that a goal was reached, whether it counts as a lead or not, newest first. */
    public function reached(string $name, Carbon $from, Carbon $to): Builder
    {
        return $this->events([$from->toDateString(), $to->toDateString()])->where(['e.kind' => 'action', 'e.name' => $name])
            ->whereNotExists(fn (Builder $earlier) => $earlier->selectRaw('1')->from('events as b')
                ->whereColumn('b.visit_id', 'e.visit_id')->whereColumn('b.day', 'e.day')->whereColumn('b.id', '<', 'e.id')
                ->where(['b.kind' => 'action', 'b.name' => $name]))
            ->select('e.id', 'e.day', 'e.visit_id', 'e.occurred_at', 'e.path', 'e.is_lead', 'v.started_at', 'v.source', 'v.device', 'v.browser', 'v.system', 'v.city', 'v.country')
            ->orderByDesc('e.occurred_at')->orderByDesc('e.id');
    }

    /** @return Collection<string, Collection<int, object>> how often each meta value was sent, by key. The automatic keys come first. */
    public function meta(Carbon $from, Carbon $to, string $orderBy = 'visitors'): Collection
    {
        return self::byKey($this->top('meta', $from, $to, 500, $orderBy));
    }

    /**
     * What was sent along with one row in a list, by key: a kind of lead, a page, a city and so on.
     *
     * @return Collection<string, Collection<int, object>>
     */
    public function rowMeta(string $dimension, string $value, Carbon $from, Carbon $to): Collection
    {
        $range = [$from->max($this->site->rawSince())->toDateString(), $to->toDateString()];
        $row = $this->filtered($dimension === 'meta' ? $this->filters : [...$this->filters, new Filter($dimension, $value)]);
        $actions = Dimension::countsActions($dimension);

        $query = $row->metaRows($range, $actions ? $dimension : null);
        match ($dimension) {
            'page' => $query->where('e.path', $value),
            'meta' => $query->whereRaw(...self::metaIs('e', new Filter('meta', $value))),
            default => null,
        };

        return self::byKey($row->summed($query, 'value')->orderByDesc($actions ? 'actions' : 'visitors')->orderByDesc('leads')->orderBy('value')->limit(200)->get());
    }

    /** @return Collection<string, int> visitors, or actions, for one row in a list, keyed by date */
    public function rowByDay(string $dimension, string $value, Carbon $from, Carbon $to): Collection
    {
        $column = Dimension::countsActions($dimension) ? 'actions' : 'visitors';

        return DB::query()->fromSub($this->source($from, $to, $dimension), 'rows_')->where('value', $value)
            ->selectRaw("day, sum({$column}) as total")->groupBy('day')
            ->pluck('total', 'day')->map(fn ($total) => (int) $total);
    }

    /** @return Collection<int, int> the same for one day, keyed by hour, or by part of the hour. A visitor counts in every hour with a hit. */
    public function rowByHour(string $dimension, string $value, Carbon $from, Carbon $to): Collection
    {
        $row = $dimension === 'meta' ? $this : $this->filtered([...$this->filters, new Filter($dimension, $value)]);
        $slot = $this->slot('e.hour', 'e.occurred_at');
        $query = $row->events([$from->toDateString(), $to->toDateString()]);
        match ($dimension) {
            'lead', 'event' => $query->whereRaw(...$row->matching('e', $dimension === 'lead')),
            'page' => $query->where(['e.kind' => 'pageview', 'e.path' => $value]),
            'meta' => $query->whereRaw(...self::metaIs('e', new Filter('meta', $value))),
            default => null,
        };

        return $query->selectRaw($slot.' as slot, '.(Dimension::countsActions($dimension) ? 'count(*)' : 'count(distinct v.visitor)').' as total')
            ->groupBy('slot')->pluck('total', 'slot')->map(fn ($total) => (int) $total);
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

        if ($this->filters !== [] || $this->since) {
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
            $dimension === Dimension::PLACE => $this->visitRows($range, 'v.day', "left(concat(v.country, '/', v.city), 255)"),
            isset(Dimension::VISIT[$dimension]) => $this->visitRows($range, 'v.day', 'v.'.Dimension::VISIT[$dimension]),
            $dimension === 'page' => $this->pageRows($range),
            $dimension === 'meta' => $this->metaRows($range),
            default => $this->events($range)
                ->whereRaw(...$this->matching('e', $dimension === 'lead'))
                ->selectRaw('e.day, e.name as value, count(distinct v.visitor) as visitors, count(distinct v.id) as visits,
                    0 as converted, 0 as pageviews, 0 as leads, 0 as seconds, count(*) as actions')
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
                sum(e.kind = 'pageview') as pageviews, sum({$match}) as leads, 0 as seconds, 0 as actions", [...$bindings, ...$bindings])
            ->groupBy('e.day', 'e.path');
    }

    /** One row for each key and value, as "plan=Pro". $actions is "lead" or "event" to count only those. */
    private function metaRows(array $range, ?string $actions = null): Builder
    {
        $value = "concat(m.name, '=', json_unquote(json_extract(e.meta, concat('$.\"', m.name, '\"'))))";
        $query = $this->events($range)
            ->crossJoin(DB::raw("json_table(json_keys(e.meta), '$[*]' columns (name varchar(40) path '$')) as m"))
            ->selectRaw("e.day, {$value} as value, count(distinct v.visitor) as visitors, count(distinct v.id) as visits,
                count(distinct if(e.is_lead, v.id, null)) as converted, sum(e.kind = 'pageview') as pageviews,
                sum(e.is_lead) as leads, 0 as seconds, count(*) as actions")
            ->where('e.kind', '!=', 'repeat')
            ->groupBy('e.day', DB::raw($value));

        return match (true) {
            $actions !== null => $query->whereRaw(...$this->matching('e', $actions === 'lead')),
            $this->wanted('lead') !== [] => $query->whereRaw(...$this->matching('e', true)),
            $this->wanted('event') !== [] => $query->whereRaw(...$this->matching('e', false)),
            $this->wanted('meta') !== [] => $query->whereRaw(...$this->matchingMeta('e')),
            default => $query,
        };
    }

    /**
     * The leads, or the other events, that the filters ask for.
     *
     * @return array{string, list<string>} SQL and bindings
     */
    private function matching(string $table, bool $leads): array
    {
        $sql = self::action($table, $leads);
        $bindings = [];
        foreach ($this->wanted($leads ? 'lead' : 'event') as $filter) {
            [$nameSql, $nameBindings] = $filter->names("{$table}.name");
            $sql .= " and {$nameSql}";
            $bindings = [...$bindings, ...$nameBindings];
        }
        if ($this->wanted('meta') !== []) {
            [$metaSql, $metaBindings] = $this->matchingMeta($table);
            $sql .= " and {$metaSql}";
            $bindings = [...$bindings, ...$metaBindings];
        }

        return ["({$sql})", $bindings];
    }

    private static function action(string $table, bool $leads): string
    {
        return "{$table}.kind = 'action' and {$table}.is_lead = ".(int) $leads;
    }

    /** @return list<Filter> the filters that ask for something. Those that ask for visits without it do not pick what to count. */
    private function wanted(string $dimension): array
    {
        return array_values(array_filter($this->filters, fn (Filter $filter) => $filter->dimension === $dimension && ! $filter->isNegative()));
    }

    /** @return array{string, list<string>} */
    private function matchingMeta(string $table): array
    {
        $found = array_map(fn (Filter $filter) => self::metaIs($table, $filter), $this->wanted('meta'));

        return ['('.implode(' and ', array_column($found, 0)).')', array_merge(...array_column($found, 1))];
    }

    /** @return array{string, list<string>} */
    private static function metaIs(string $table, Filter $filter): array
    {
        $pair = Meta::split($filter->value);
        if (! $pair) {
            return ['0', []];
        }
        $value = "json_unquote(json_extract({$table}.meta, ?))";
        $path = '$."'.$pair[0].'"';
        if (! $filter->isPart()) {
            return ["({$table}.kind != 'repeat' and ifnull({$value} = ?, 0))", [$path, $pair[1]]];
        }

        return ["({$table}.kind != 'repeat' and ifnull(locate(?, {$value} collate utf8mb4_0900_as_ci) > 0, 0))", [trim($pair[1]), $path]];
    }

    /** $day and $value are fixed SQL from this class, never input. */
    private function visitRows(array $range, ?string $day, string $value): Builder
    {
        $query = $this->filteredVisits($range);
        $leads = 'v.leads';
        $pageviews = 'v.pageviews';

        if ($this->wanted('lead') !== [] || $this->wanted('meta') !== [] || $this->since) {
            $leads = 'ifnull(c.total, 0)';
            [$match, $bindings] = $this->matching('k', true);
            $counts = DB::table('events as k')->where('k.site_id', $this->site->id)->whereBetween('k.day', $range)
                ->selectRaw("k.visit_id, k.day, sum({$match}) as total, sum(k.kind = 'pageview') as pageviews", $bindings)
                ->groupBy('k.visit_id', 'k.day');
            if ($this->since) {
                $pageviews = 'ifnull(c.pageviews, 0)';
                $this->inHour($counts, 'k.occurred_at');
            } else {
                $counts->whereRaw($match, $bindings);
            }
            $query->leftJoinSub($counts, 'c', fn ($join) => $join->on('c.visit_id', '=', 'v.id')->on('c.day', '=', 'v.day'));
        }

        return $query
            ->selectRaw(($day ? "{$day} as day, " : '')."{$value} as value, count(distinct v.visitor) as visitors,
                count(*) as visits, sum({$leads} > 0) as converted, sum({$pageviews}) as pageviews,
                sum({$leads}) as leads, sum(v.seconds) as seconds, 0 as actions")
            ->groupBy(array_map(DB::raw(...), array_values(array_filter([$day, $value === "''" ? null : $value]))));
    }

    /**
     * What happened in the visits the filters pick, as "e", with the visits as "v".
     *
     * @param  array{string, string}  $range
     */
    public function events(array $range): Builder
    {
        $query = $this->filteredVisits($range)
            ->join('events as e', fn ($join) => $join->on('e.visit_id', '=', 'v.id')->on('e.day', '=', 'v.day'));

        return $this->since ? $this->inHour($query, 'e.occurred_at') : $query;
    }

    private function inHour(Builder $query, string $column): Builder
    {
        return $query->where($column, '>=', $this->since->copy()->utc())->where($column, '<', $this->until->copy()->utc());
    }

    private function filteredVisits(array $range): Builder
    {
        $query = DB::table('visits as v')->where('v.site_id', $this->site->id)->whereBetween('v.day', $range);
        if ($this->since) {
            $query->where('v.last_seen_at', '>=', $this->since->copy()->utc())->where('v.started_at', '<', $this->until->copy()->utc());
        }

        foreach ($this->filters as $filter) {
            if ($column = Dimension::VISIT[$filter->dimension] ?? null) {
                [$sql, $bindings] = $filter->names("v.{$column}");
                $query->whereRaw($filter->isNegative() ? "not ({$sql})" : $sql, $bindings);

                continue;
            }
            $query->whereExists(function (Builder $exists) use ($filter, $range) {
                [$sql, $bindings] = match ($filter->dimension) {
                    'page' => $filter->names('f.path'),
                    'meta' => self::metaIs('f', $filter),
                    // Not a dimension, so it cannot come from an address. GoalStats uses it.
                    'goal' => ["f.kind = 'action' and f.name = ?", [$filter->value]],
                    // What the visit should be without is that action, whatever else the filters say about it.
                    default => $filter->isNegative() ? $filter->names('f.name') : $this->matching('f', $filter->dimension === 'lead'),
                };
                $exists->selectRaw('1')->from('events as f')
                    ->whereColumn('f.visit_id', 'v.id')->whereColumn('f.day', 'v.day')->whereBetween('f.day', $range)
                    ->when($filter->dimension === 'page', fn (Builder $pages) => $pages->where('f.kind', 'pageview'))
                    ->when(Dimension::countsActions($filter->dimension), fn (Builder $actions) => $actions->whereRaw(self::action('f', $filter->dimension === 'lead')))
                    ->whereRaw($sql, $bindings);
            }, not: $filter->isNegative());
        }

        return $query;
    }
}
