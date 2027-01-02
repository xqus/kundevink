<?php

namespace App\Http\Controllers;

use App\Models\SavedView;
use App\Models\Site;
use App\Search\SearchTerms;
use App\Stats\Chart;
use App\Stats\Dimension;
use App\Stats\Filter;
use App\Stats\PageTitles;
use App\Stats\SiteStats;
use App\Stats\Tip;
use App\Support\Format;
use App\Support\Period;
use App\Support\Symbol;
use App\Support\TimeZones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Rows in each card on the dashboard, and in the whole list behind it. */
    public const CARD_ROWS = 5;

    public const LIST_ROWS = 500;

    /** Values of each kind that the filter bar can suggest. */
    private const SUGGESTED = 200;

    /** Query keys that make up a view, for saved views and links. */
    private const VIEW_KEYS = ['period', 'from', 'to', 'compare', 'step', 'weekdays', 'filter', 'metric'];

    public function show(Request $request, Site $site): View
    {
        $savedViews = $site->savedViews()->orderBy('name')->get();

        return view('dashboard.show', self::data($request, $site) + [
            'choices' => $request->user()->view_choices ?? [],
            'savedViews' => $savedViews,
            'shownView' => $savedViews->first(fn (SavedView $view) => $view->isShown(self::viewQuery($request))),
            'detailsUrl' => fn (string $dimension, ?string $key = null) => route('details', ['site' => $site, 'dimension' => $dimension, 'key' => $key] + self::viewQuery($request)),
            'termsUrl' => route('search-terms', ['site' => $site] + self::viewQuery($request)),
        ]);
    }

    public function searchTerms(Request $request, Site $site): View
    {
        return self::termList($request, $site, fn (array $query) => route('dashboard', ['site' => $site] + $query));
    }

    public function details(Request $request, Site $site, string $dimension): View
    {
        return self::list($request, $site, $dimension, fn (array $query) => route('dashboard', ['site' => $site] + $query));
    }

    public function filterValues(Request $request, Site $site): JsonResponse
    {
        return self::suggestions($request, $site);
    }

    /** What the filter bar suggests: the values the site had in the period, by dimension, the most common first. */
    public static function suggestions(Request $request, Site $site): JsonResponse
    {
        $period = Period::fromRequest($request, $site);
        // Without the other filters, so that the finished days come from the daily totals.
        $stats = (new SiteStats($site))->within($period);

        return response()->json(collect(Dimension::LABELS)->map(fn (array $labels, string $dimension) => $stats
            ->top($dimension, $period->from, $period->to, self::SUGGESTED)
            ->map(fn (object $row) => [
                'value' => $row->value,
                'text' => Format::value($dimension, $row->value),
                'count' => Dimension::countsActions($dimension) ? $row->actions : $row->visitors,
            ])));
    }

    public function live(Site $site): JsonResponse
    {
        return response()->json(['visitors' => (new SiteStats($site))->liveVisitors()]);
    }

    /** The map over visitors right now. Without "after" the hits are what has just happened, and are not played. */
    public function liveMap(Request $request, Site $site): JsonResponse
    {
        $stats = new SiteStats($site);
        $home = TimeZones::country($site->timezone);
        $after = $request->has('after') ? max(0, $request->integer('after')) : null;
        $cursor = $after ?? $stats->lastEventId();
        $hits = $after === null ? $stats->recentHits() : $stats->hitsAfter($after);

        $sessions = $stats->liveSessions();
        $titles = PageTitles::for($site, $sessions->pluck('exit_path')->concat($hits->where('kind', 'pageview')->pluck('path'))->map(strval(...)));

        return response()->json([
            'visitors' => $stats->liveVisitors(),
            'places' => $stats->livePlaces()->map(fn ($row) => self::spot($row, $home) + ['visitors' => (int) $row->visitors, 'sessions' => (int) $row->sessions]),
            'sessions' => $sessions->map(fn ($row) => self::spot($row, $home) + self::session($row, $site) + ['page' => $row->exit_path, 'page_title' => $titles[$row->exit_path]]),
            'hits' => $hits->map(function ($row) use ($site, $home, $titles) {
                $at = Carbon::parse($row->occurred_at);

                return self::spot($row, $home) + self::session($row, $site) + [
                    'at' => $at->timestamp,
                    'time' => $at->timezone($site->timezone)->format('H.i'),
                    'text' => $row->kind === 'pageview' ? $row->path : Format::action($row->name),
                    'page_title' => $row->kind === 'pageview' ? $titles[$row->path] : null,
                    'lead' => $row->is_lead ? route('leads.show', [$site, $row->day, $row->id]) : null,
                ];
            }),
            'cursor' => max($cursor, $hits->last()->id ?? 0),
        ]);
    }

    /** @return array{session: int, title: string, url: string, symbols: list<array{url: string, name: string, flag: bool}>} */
    private static function session(object $row, Site $site): array
    {
        return ['session' => $row->visit_id, 'title' => Format::session($row->visit_id), 'url' => route('visits.show', [$site, $row->day, $row->visit_id]), 'symbols' => Symbol::visit($row)];
    }

    /** @return array{key: string, name: string, lat: float|null, lon: float|null} */
    private static function spot(object $row, string $home): array
    {
        $country = $row->country === '' ? '' : Format::country($row->country);

        return [
            'key' => $row->country.'/'.$row->city,
            'name' => match (true) {
                $row->city !== '' => in_array($row->country, [$home, ''], true) ? $row->city : "{$row->city}, {$country}",
                $country !== '' => "{$country}, ukjent by",
                default => 'Ukjent sted',
            },
            'lat' => $row->lat === null ? null : (float) $row->lat,
            'lon' => $row->lon === null ? null : (float) $row->lon,
        ];
    }

    /** Everything the dashboard shows. Also used for the page shared from the Monday email. */
    public static function data(Request $request, Site $site): array
    {
        [$period, $filters, $stats] = self::context($request, $site);
        $covered = $stats->covers($period->from);

        $panels = [];
        foreach (Dimension::PANELS as $dimensions) {
            $panel = [];
            foreach ($dimensions as $dimension) {
                // Shares are of everything, so actions need the whole list.
                $rows = $stats->top($dimension, $period->from, $period->to, Dimension::countsActions($dimension) ? self::LIST_ROWS : self::CARD_ROWS + 1);
                $panel[$dimension] = ['rows' => $rows->take(self::CARD_ROWS), 'more' => $rows->count() > self::CARD_ROWS, 'sum' => $rows->sum('actions')];
            }
            $panels[] = $panel;
        }

        return [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $covered,
            'chart' => (new Chart($site, $stats, $period))->data(),
            'metric' => array_key_exists(is_string($request->input('metric')) ? $request->input('metric') : '', Chart::METRICS) ? $request->input('metric') : 'leads',
            'panels' => $panels,
            'meta' => $stats->meta($period->from, $period->to),
            'tip' => $filters || $period->since ? null : Tip::find($site, $stats, $period->from, $period->to)?->text,
            'latest' => $stats->leads($period->from->max($site->rawSince()), $period->to)->first(),
            'live' => (new SiteStats($site))->liveVisitors(),
            'search' => (new SearchTerms($site, $period))->overview(self::CARD_ROWS),
        ];
    }

    /**
     * Every search term from Google in the period, or one of them over time.
     *
     * @param  callable(array<string, mixed>): string  $dashboard  address of the dashboard with a query
     */
    public static function termList(Request $request, Site $site, callable $dashboard, bool $shared = false): View
    {
        $period = Period::fromRequest($request, $site);
        $terms = new SearchTerms($site, $period);
        $search = $terms->overview(self::LIST_ROWS) ?? abort(404);

        if (is_string($request->input('row'))) {
            return view('partials.search-term-row', ['bucket' => $period->bucket(), 'points' => $terms->points($request->input('row'))]);
        }

        return view('dashboard.search-terms', [
            'site' => $site,
            'period' => $period,
            'search' => $search,
            'shared' => $shared,
            'backUrl' => $dashboard(self::viewQuery($request)),
        ]);
    }

    /**
     * The whole list behind a card on the dashboard, or what was sent along with one of its rows.
     *
     * @param  callable(array<string, mixed>): string  $dashboard  address of the dashboard with a query
     */
    public static function list(Request $request, Site $site, string $dimension, callable $dashboard, bool $shared = false): View
    {
        $dimension = Dimension::exists($dimension) ? $dimension : abort(404);
        [$period, $filters, $stats] = self::context($request, $site);

        if ($request->has('row')) {
            // Laravel turns an empty value into null. Empty means "Ukjent" here.
            $value = is_string($request->input('row')) ? $request->input('row') : '';

            $raw = $site->rawSince()->toDateString();

            $country = $dimension === 'country' ? $value : '';

            return view('partials.row-meta', [
                'country' => $country,
                'cities' => $country === '' ? collect() : $stats->cities($country, $period->from, $period->to, self::LIST_ROWS),
                // With the country too, since several countries can have a city with the same name.
                'cityUrl' => fn (string $city) => $dashboard(['filter' => ['country' => $country, 'city' => $city] + $filters] + self::viewQuery($request)),
                'meta' => $stats->rowMeta($dimension, $value, $period->from, $period->to),
                // Meta only exists as long as the raw visits do, so its shares are of the same days.
                'total' => $stats->rowByDay($dimension, $value, $period->from, $period->to)->filter(fn ($total, $day) => $day >= $raw)->sum(),
                'actions' => Dimension::countsActions($dimension),
                'bucket' => $period->bucket(),
                'points' => (new Chart($site, $stats, $period))->row($dimension, $value),
            ]);
        }

        $meta = $stats->meta($period->from, $period->to);
        $key = $dimension === 'meta' && is_string($request->input('key')) ? $request->input('key') : null;
        $query = self::viewQuery($request);

        return view('dashboard.details', [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $stats->covers($period->from),
            'dimension' => $dimension,
            'metaKey' => $key,
            'rows' => $key === null ? $stats->top($dimension, $period->from, $period->to, self::LIST_ROWS) : $meta->get($key, collect()),
            'shared' => $shared,
            'backUrl' => $dashboard($query),
            'rowUrl' => fn (string $value) => $dashboard(['filter' => [$dimension => $value] + $filters] + $query),
            'metaUrl' => fn (string $value) => $request->fullUrlWithQuery(['row' => $value]),
        ]);
    }

    public function leads(Request $request, Site $site): View
    {
        [$period, $filters, $stats] = self::context($request, $site);
        $rows = $stats->leads($period->from, $period->to)->simplePaginate(50)->withQueryString();

        return view('dashboard.leads', [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $period->from->gte($site->rawSince()),
            'rows' => $rows,
            'kinds' => is_string($filters['lead'] ?? null) ? collect() : $stats->top('lead', $period->from, $period->to, 20),
            'meta' => is_string($filters['lead'] ?? null) ? $stats->meta($period->from, $period->to, 'leads') : null,
            'total' => $stats->totals($period->from, $period->to)->leads,
            'periodQuery' => array_filter($request->only(['period', 'from', 'to']), is_string(...)),
            'titles' => PageTitles::for($site, $rows->pluck('path')),
        ]);
    }

    /** One lead, with what happened before and after it in the same visit. */
    public function leadDetail(Request $request, Site $site, string $day, int $event): View
    {
        abort_unless(Carbon::canBeCreatedFromFormat($day, 'Y-m-d'), 404);
        $day = Carbon::parse($day);
        $stats = new SiteStats($site);
        $period = Period::fromRequest($request, $site);
        $row = $stats->leads($day, $day)->where('e.id', $event)->first() ?? abort(404);
        $same = (new SiteStats($site, ['lead' => $row->name]))->within($period);
        $trail = self::trail($site, $row->day, $row->visit_id);

        return view('dashboard.lead-detail', [
            'site' => $site,
            'row' => $row,
            'period' => $period,
            'meta' => $same->meta($period->from, $period->to, 'leads'),
            'total' => $same->totals($period->from, $period->to)->leads,
            'trail' => $trail,
            'titles' => PageTitles::for($site, $trail->pluck('path')->push($row->path)),
        ]);
    }

    public function visits(Request $request, Site $site): View
    {
        [$period, $filters, $stats] = self::context($request, $site);
        $visits = $stats->visits($period->from, $period->to)->simplePaginate(30)->withQueryString();
        $events = DB::table('events')->where('site_id', $site->id)
            ->whereIn('visit_id', $visits->pluck('id'))->whereIn('day', $visits->pluck('day')->unique())
            ->orderBy('id')->limit(5000)->get()->groupBy('visit_id');

        return view('dashboard.visits', [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $period->from->gte($site->rawSince()),
            'visits' => $visits,
            'events' => $events,
        ]);
    }

    /** One session, with everything that happened in it. */
    public function visitDetail(Site $site, string $day, int $visit): View
    {
        abort_unless(Carbon::canBeCreatedFromFormat($day, 'Y-m-d'), 404);
        $day = Carbon::parse($day);
        $row = (new SiteStats($site))->visits($day, $day)->where('v.id', $visit)->first() ?? abort(404);
        $trail = self::trail($site, $row->day, $row->id);

        return view('dashboard.visit-detail', [
            'site' => $site,
            'row' => $row,
            'trail' => $trail,
            'titles' => PageTitles::for($site, $trail->pluck('path')->push($row->entry_path)),
        ]);
    }

    /** @return Collection<int, object> what happened in one session, in order */
    private static function trail(Site $site, string $day, int $visit): Collection
    {
        return DB::table('events')->where(['site_id' => $site->id, 'visit_id' => $visit, 'day' => $day])
            ->orderBy('occurred_at')->orderBy('id')->limit(200)->get();
    }

    public function saveView(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate(self::nameRules());
        parse_str($request->string('query')->limit(2000, '')->toString(), $query);
        $site->savedViews()->create([
            'name' => $data['name'],
            'query' => array_intersect_key($query, array_flip(self::VIEW_KEYS)),
        ]);

        return back()->with('status', "«{$data['name']}» er lagret. Du finner den under «Lagrede visninger».");
    }

    public function renameView(Request $request, Site $site, SavedView $view): RedirectResponse
    {
        abort_unless($view->site_id === $site->id, 404);
        $view->update($request->validate(self::nameRules()));

        return back()->with('status', "Visningen heter nå «{$view->name}».");
    }

    /** Deleted at once. Undo saves it again. */
    public function deleteView(Site $site, SavedView $view): RedirectResponse
    {
        abort_unless($view->site_id === $site->id, 404);
        $view->delete();

        return back()->with('status', "«{$view->name}» er slettet.")->with('undo', [
            'url' => route('views.store', $site),
            'fields' => ['name' => $view->name, 'query' => http_build_query(Filter::keepEmpty($view->query))],
        ]);
    }

    /** @return array<string, string> */
    private static function nameRules(): array
    {
        return ['name' => 'required|string|max:'.SavedView::MAX_NAME];
    }

    /** @return array{Period, array<string, string|array<string, string>>, SiteStats} */
    public static function context(Request $request, Site $site): array
    {
        $filters = Filter::read($request->input('filter'));
        $period = Period::fromRequest($request, $site);

        return [$period, $filters, (new SiteStats($site, $filters))->within($period)];
    }

    public static function viewQuery(Request $request): array
    {
        $query = array_filter($request->only(self::VIEW_KEYS), fn ($value) => $value !== null);
        if (is_array($query['filter'] ?? null)) {
            $query['filter'] = Filter::keepEmpty($query['filter']);
        }

        return $query;
    }
}
