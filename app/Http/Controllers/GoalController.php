<?php

namespace App\Http\Controllers;

use App\Models\Funnel;
use App\Models\Goal;
use App\Models\Site;
use App\Stats\ActionRules;
use App\Stats\Chart;
use App\Stats\Goals;
use App\Stats\GoalStats;
use App\Stats\PageTitles;
use App\Support\Format;
use App\Support\PathPattern;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Goals are pages and events picked here, together with every kind of lead the site has. */
class GoalController extends Controller
{
    /** Every goal with its numbers, or one of them when it is named in the address. */
    public function index(Request $request, Site $site): View
    {
        if (is_string($request->input('goal'))) {
            return $this->show($request, $site, $request->input('goal'));
        }
        [$period, $filters, $stats] = DashboardController::context($request, $site);
        unset($filters['lead'], $filters['event']);

        return view('goals.index', [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $period->from->gte($site->rawSince()),
            'goals' => (new GoalStats($site, $stats->filtered($filters), $period))->all(),
            'periodQuery' => array_filter($request->only(['period', 'from', 'to']), is_string(...)),
        ]);
    }

    /** One goal: how often it was reached, and how the visitors got there. */
    private function show(Request $request, Site $site, string $name): View
    {
        [$period, $filters, $everyone] = DashboardController::context($request, $site);
        unset($filters['lead'], $filters['event']);
        $everyone = $everyone->filtered($filters);
        $reached = $everyone->filtered($filters + ['goal' => $name]);
        $stats = new GoalStats($site, $everyone, $period);
        $row = $stats->find($name) ?? abort(404);
        $journeys = $stats->journeys($name, $row->goal);
        $routes = GoalStats::routes($journeys);
        $lastPages = GoalStats::lastPages($journeys);
        $latest = $journeys->take(10);
        $split = fn (array $dimensions) => collect($dimensions)->mapWithKeys(fn (string $dimension) => [$dimension => $stats->split($reached, $dimension)]);

        return view('goals.show', [
            'site' => $site,
            'row' => $row,
            'period' => $period,
            'filters' => $filters,
            'covered' => $period->from->gte($site->rawSince()),
            'change' => $row->before === null || $period->isOnlyToday() ? null : Chart::change('leads', $row->count, $row->before),
            'points' => self::points(new Chart($site, $everyone, $period), $name),
            'journeys' => $journeys,
            'routes' => $routes,
            'lastPages' => $lastPages,
            'latest' => $latest,
            'origins' => $split(GoalStats::ORIGINS),
            'visitors' => $split(GoalStats::VISITORS),
            'titles' => PageTitles::for($site, $routes->pluck('steps')->concat($latest->pluck('steps'))->flatten()->concat($lastPages->keys())->filter()->map(strval(...))),
        ]);
    }

    /** @return list<array{label: string, short: string, value: ?int}> */
    private static function points(Chart $chart, string $name): array
    {
        return array_map(
            fn (array $lead, array $event) => ['value' => $lead['value'] === null ? null : $lead['value'] + $event['value']] + $lead,
            $chart->row('lead', $name),
            $chart->row('event', $name),
        );
    }

    public function create(Site $site, ActionRules $rules): View
    {
        return view('goals.form', ['site' => $site, 'goal' => null, 'events' => $rules->known($site)->where('is_lead', false)->values()] + self::suggestions($site));
    }

    public function store(Request $request, Site $site, Goals $goals, ActionRules $rules): RedirectResponse
    {
        $request->validate(['type' => 'required|in:page,event']);

        if ($request->input('type') === 'event') {
            $name = trim($request->validate(['event' => 'required|string|max:100'])['event']);
            $name = $rules->known($site)->pluck('name')->concat(ActionRules::AUTOMATIC)->first(fn (string $stored) => Format::action($stored) === $name) ?? $name;
            if ($site->goals()->where('name', $name)->exists()) {
                throw ValidationException::withMessages(['event' => 'Du har allerede et mål med dette navnet.']);
            }
            $site->goals()->create(['name' => $name]);
            $count = DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action', 'name' => $name])
                ->where('day', '>=', $site->rawSince()->toDateString())->distinct()->count('visit_id');

            return self::saved($site, $name, $count, 'Vi teller det fra første gang nettsiden melder fra om «'.Format::action($name).'».');
        }

        $goal = self::orTryAgain(fn () => $goals->create($site, self::page($request, $site)));

        return self::saved($site, $goal->name, $goals->reached($goal), 'Ingen har åpnet siden de siste '.config('product.retention_days').' dagene. Sjekk adressen hvis du hadde ventet noen.');
    }

    public function edit(Site $site, Goal $goal): View
    {
        abort_unless($goal->site_id === $site->id, 404);

        return view('goals.form', ['site' => $site, 'goal' => $goal, 'events' => collect(), 'usedIn' => self::usedIn($goal)] + self::suggestions($site));
    }

    public function update(Request $request, Site $site, Goal $goal, Goals $goals): RedirectResponse
    {
        abort_unless($goal->site_id === $site->id && $goal->isPage(), 404);
        $data = self::page($request, $site, $goal);
        self::orTryAgain(fn () => $goals->update($site, $goal, $data));

        return self::saved($site, $goal->name, $goals->reached($goal), 'Ingen har åpnet siden de siste '.config('product.retention_days').' dagene. Sjekk adressen hvis du hadde ventet noen.');
    }

    public function destroy(Site $site, Goal $goal, Goals $goals): RedirectResponse
    {
        abort_unless($goal->site_id === $site->id, 404);
        if (self::usedIn($goal)->isNotEmpty()) {
            return redirect()->route('goals.edit', [$site, $goal]);
        }
        self::orTryAgain(fn () => $goals->delete($site, $goal));

        return redirect()->route('goals', $site)->with('status', "Målet «{$goal->name}» er slettet.");
    }

    /** @return Collection<int, Funnel> funnels that would lose a step without the goal */
    private static function usedIn(Goal $goal): Collection
    {
        return Funnel::where('site_id', $goal->site_id)->whereHas('steps', fn ($steps) => $steps->where('goal_id', $goal->id))->orderBy('name')->get();
    }

    /** @return array{name: string, pattern: string, is_lead: bool} */
    private static function page(Request $request, Site $site, ?Goal $goal = null): array
    {
        $request->merge([
            'name' => trim($request->string('name')->toString()),
            'pattern' => $request->filled('pattern') ? PathPattern::normalise($request->string('pattern')->toString(), $site->host) : null,
        ]);
        $taken = DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action'])->where('day', '>=', $site->rawSince()->toDateString())->whereNull('goal_id')->distinct()->pluck('name')
            ->concat([...ActionRules::AUTOMATIC, 'other']);

        $data = $request->validate([
            'is_lead' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:100',
                Rule::unique('goals')->where('site_id', $site->id)->ignore($goal?->id),
                Rule::notIn($taken->concat($taken->map(Format::action(...)))->all()),
            ],
            'pattern' => ['required', 'string', 'max:255', 'not_regex:~^[/*]*\*[/*]*$~'],
        ], [
            'is_lead.*' => 'Velg om målet skal telle som kundevink.',
            'name.required' => 'Gi målet et navn.',
            'name.unique' => 'Du har allerede et mål med dette navnet.',
            'name.not_in' => 'Navnet er allerede i bruk av en hendelse. Velg et annet.',
            'pattern.required' => 'Skriv adressen til siden.',
            'pattern.not_regex' => 'Dette passer med alle sidene. Skriv hvilken side det gjelder.',
        ]);

        return ['is_lead' => (bool) $data['is_lead']] + $data;
    }

    private static function orTryAgain(callable $change): mixed
    {
        try {
            return $change();
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['name' => 'Målet ble ikke lagret, fordi vi var opptatt med å telle besøk. Prøv igjen.']);
        }
    }

    private static function saved(Site $site, string $name, int $count, string $none): RedirectResponse
    {
        return redirect()->route('goals', ['site' => $site, 'goal' => $name])
            ->with('status', 'Målet er lagret. '.($count ? 'Det ble nådd i '.Format::number($count).' besøk de siste '.config('product.retention_days').' dagene.' : $none));
    }

    /** @return array{pages: Collection<int, string>} addresses to choose from while typing */
    private static function suggestions(Site $site): array
    {
        return ['pages' => DB::table('pages')->where('site_id', $site->id)->orderBy('path')->limit(300)->pluck('path')];
    }
}
