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

/** Goals are the kinds of leads a site has: pages picked here, and events the site sends. */
class GoalController extends Controller
{
    /** One goal: how often it was reached, and how the visitors got there. */
    public function show(Request $request, Site $site): View|RedirectResponse
    {
        if (! is_string($request->input('goal'))) {
            return redirect()->route('leads', $site);
        }
        $name = $request->input('goal');
        [$period, $filters, $everyone] = DashboardController::context($request, $site);
        unset($filters['lead']);
        $everyone = $everyone->filtered($filters);
        $reached = $everyone->filtered($filters + ['lead' => $name]);
        $stats = new GoalStats($site, $everyone, $period);
        $row = $stats->find($name) ?? abort(404);
        $journeys = $stats->journeys($reached, $row->goal);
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
            'points' => (new Chart($site, $everyone, $period))->row('lead', $name),
            'journeys' => $journeys,
            'routes' => $routes,
            'lastPages' => $lastPages,
            'latest' => $latest,
            'origins' => $split(GoalStats::ORIGINS),
            'visitors' => $split(GoalStats::VISITORS),
            'titles' => PageTitles::for($site, $routes->pluck('steps')->concat($latest->pluck('steps'))->flatten()->concat($lastPages->keys())->filter()->map(strval(...))),
        ]);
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
            $name = $rules->known($site)->pluck('name')->concat(['phone', 'email', 'form'])->first(fn (string $stored) => Format::action($stored) === $name) ?? $name;
            if ($site->goals()->where('name', $name)->exists()) {
                throw ValidationException::withMessages(['event' => 'Du har allerede et mål med dette navnet.']);
            }
            $rules->set($site, $name, true);
            $count = DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action', 'name' => $name, 'is_lead' => true])
                ->where('day', '>=', $site->rawSince()->toDateString())->count();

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
        abort_unless($goal->site_id === $site->id, 404);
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

        return redirect()->route('leads', $site)->with('status', "Målet «{$goal->name}» er slettet.");
    }

    /** @return Collection<int, Funnel> funnels that would lose a step without the goal */
    private static function usedIn(Goal $goal): Collection
    {
        return Funnel::where('site_id', $goal->site_id)->whereHas('steps', fn ($steps) => $steps->where('goal_id', $goal->id))->orderBy('name')->get();
    }

    /** @return array{name: string, pattern: string} */
    private static function page(Request $request, Site $site, ?Goal $goal = null): array
    {
        $request->merge([
            'name' => trim($request->string('name')->toString()),
            'pattern' => $request->filled('pattern') ? PathPattern::normalise($request->string('pattern')->toString(), $site->host) : null,
        ]);
        $taken = DB::table('events')->where(['site_id' => $site->id, 'kind' => 'action'])->where('day', '>=', $site->rawSince()->toDateString())->whereNull('goal_id')->distinct()->pluck('name')
            ->concat($site->actionRules()->pluck('name'))->concat(['phone', 'email', 'form', 'other']);

        return $request->validate([
            'name' => ['required', 'string', 'max:100',
                Rule::unique('goals')->where('site_id', $site->id)->ignore($goal?->id),
                Rule::notIn($taken->concat($taken->map(Format::action(...)))->all()),
            ],
            'pattern' => ['required', 'string', 'max:255', 'not_regex:~^[/*]*\*[/*]*$~'],
        ], [
            'name.required' => 'Gi målet et navn.',
            'name.unique' => 'Du har allerede et mål med dette navnet.',
            'name.not_in' => 'Navnet er allerede i bruk av en hendelse. Velg et annet.',
            'pattern.required' => 'Skriv adressen til siden.',
            'pattern.not_regex' => 'Dette passer med alle sidene. Skriv hvilken side det gjelder.',
        ]);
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
        return redirect()->route('goals.show', ['site' => $site, 'goal' => $name])
            ->with('status', 'Målet er lagret. '.($count ? 'Det ble nådd i '.Format::number($count).' besøk de siste '.config('product.retention_days').' dagene.' : $none));
    }

    /** @return array{pages: Collection<int, string>} addresses to choose from while typing */
    private static function suggestions(Site $site): array
    {
        return ['pages' => DB::table('pages')->where('site_id', $site->id)->orderBy('path')->limit(300)->pluck('path')];
    }
}
