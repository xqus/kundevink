<?php

namespace App\Http\Controllers;

use App\Models\Funnel;
use App\Models\FunnelStep;
use App\Models\Goal;
use App\Models\Site;
use App\Stats\ActionRules;
use App\Stats\Funnels;
use App\Stats\FunnelStats;
use App\Stats\PageTitles;
use App\Support\Format;
use App\Support\PathPattern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Funnels show how many visits go from one step to the next, and where the rest leave. */
class FunnelController extends Controller
{
    public function __construct(private readonly ActionRules $rules) {}

    public function index(Request $request, Site $site): View
    {
        [$period, $filters, $stats] = DashboardController::context($request, $site);
        $funnelStats = new FunnelStats($site, $stats, $period);

        return view('funnels.index', [
            'site' => $site,
            'period' => $period,
            'filters' => $filters,
            'covered' => $stats->covers($period->from),
            'rows' => $site->funnels()->with('steps.goal')->orderBy('name')->get()->map(fn (Funnel $funnel) => (object) ['funnel' => $funnel, 'result' => $funnelStats->result($funnel)]),
            'query' => DashboardController::viewQuery($request),
        ]);
    }

    public function show(Request $request, Site $site, Funnel $funnel): View
    {
        abort_unless($funnel->site_id === $site->id, 404);
        $funnel->load('steps.goal');
        [$period, $filters, $stats] = DashboardController::context($request, $site);
        $funnelStats = new FunnelStats($site, $stats, $period);

        return view('funnels.show', [
            'site' => $site,
            'funnel' => $funnel,
            'period' => $period,
            'filters' => $filters,
            'covered' => $stats->covers($period->from),
            'result' => $funnelStats->result($funnel),
            'points' => $funnelStats->points($funnel),
            'startsLate' => $funnelStats->startsLate($funnel),
            'titles' => PageTitles::for($site, $funnel->steps->where('kind', FunnelStep::PAGE)->map->pattern()),
            'query' => DashboardController::viewQuery($request),
        ]);
    }

    public function create(Site $site): View|RedirectResponse
    {
        return $this->isFull($site) ? $this->full($site) : $this->form($site);
    }

    public function store(Request $request, Site $site, Funnels $funnels): RedirectResponse
    {
        if ($this->isFull($site)) {
            return $this->full($site);
        }

        return $this->save($request, $site, $funnels);
    }

    public function edit(Site $site, Funnel $funnel): View
    {
        abort_unless($funnel->site_id === $site->id, 404);

        return $this->form($site, $funnel->load('steps.goal'));
    }

    public function update(Request $request, Site $site, Funnel $funnel, Funnels $funnels): RedirectResponse
    {
        abort_unless($funnel->site_id === $site->id, 404);

        return $this->save($request, $site, $funnels, $funnel);
    }

    public function destroy(Site $site, Funnel $funnel): RedirectResponse
    {
        abort_unless($funnel->site_id === $site->id, 404);
        $funnel->delete();

        return redirect()->route('funnels', $site)->with('status', "Trakten «{$funnel->name}» er slettet.");
    }

    private function isFull(Site $site): bool
    {
        return $site->funnels()->count() >= Funnels::MAX_PER_SITE;
    }

    private function full(Site $site): RedirectResponse
    {
        return redirect()->route('funnels', $site)->with('warning', 'Du har '.Funnels::MAX_PER_SITE.' trakter, og flere er det ikke plass til. Slett en du ikke bruker lenger.');
    }

    private function form(Site $site, ?Funnel $funnel = null): View
    {
        $steps = $funnel ? $funnel->steps->map(fn (FunnelStep $step) => [
            'type' => $step->goal_id || $step->kind === FunnelStep::EVENT ? 'action' : 'page',
            'page' => $step->goal_id || $step->kind === FunnelStep::EVENT ? '' : $step->value,
            'action' => $step->goal_id ? "goal:{$step->goal_id}" : ($step->kind === FunnelStep::EVENT ? "event:{$step->value}" : ''),
        ])->all() : [['type' => 'page', 'page' => '/'], ['type' => 'action']];

        // Anything can have been sent in, so only what looks like steps is shown again.
        if (is_array(old('steps'))) {
            $steps = array_map(fn (mixed $step) => is_array($step) ? array_filter($step, is_string(...)) : [], array_values(old('steps')));
        }

        return view('funnels.form', [
            'site' => $site,
            'funnel' => $funnel,
            'steps' => array_pad(array_slice($steps, 0, Funnels::MAX_STEPS), Funnels::MAX_STEPS, []),
            'goals' => $site->goals()->whereNotNull('pattern')->orderBy('name')->get(),
            'events' => $this->events($site, $funnel),
            'pages' => DB::table('pages')->where('site_id', $site->id)->orderBy('path')->limit(300)->pluck('path'),
        ]);
    }

    /** @return array<string, string> stored name => name as shown: everything the site has sent lately, or that is a goal */
    private function events(Site $site, ?Funnel $funnel): array
    {
        return collect(['phone', 'email', 'form'])
            ->concat($this->rules->known($site)->pluck('name'))
            ->concat($site->goals()->whereNull('pattern')->pluck('name'))
            ->concat($funnel?->steps()->where('kind', FunnelStep::EVENT)->pluck('value') ?? [])
            ->unique()->mapWithKeys(fn (string $name) => [$name => Format::action($name)])->all();
    }

    private function save(Request $request, Site $site, Funnels $funnels, ?Funnel $funnel = null): RedirectResponse
    {
        $request->merge(['name' => trim($request->string('name')->toString())]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('funnels')->where('site_id', $site->id)->ignore($funnel?->id)],
            'steps' => ['required', 'array', 'max:'.Funnels::MAX_STEPS],
            'steps.*' => ['array'],
            'steps.*.type' => ['nullable', 'in:page,action'],
            'steps.*.page' => ['nullable', 'string', 'max:500'],
            'steps.*.action' => ['nullable', 'string', 'max:110'],
        ], [
            'name.required' => 'Gi trakten et navn.',
            'name.unique' => 'Du har allerede en trakt med dette navnet.',
            'steps.required' => 'Velg minst to steg.',
            'steps.*.page.max' => 'Adressen er for lang.',
        ]);

        $funnel = $funnels->save($site, $funnel, $data['name'], $this->steps($site, $funnel, $data['steps']));

        return redirect()->route('funnels.show', [$site, $funnel])->with('status', 'Trakten er lagret.');
    }

    /**
     * Empty steps are skipped.
     *
     * @param  array<array-key, array{type?: ?string, page?: ?string, action?: ?string}>  $rows
     * @return list<array{kind: string, value: string, goal_id: ?int}>
     */
    private function steps(Site $site, ?Funnel $funnel, array $rows): array
    {
        $events = $this->events($site, $funnel);
        $goals = $site->goals()->whereNotNull('pattern')->get()->keyBy('id');
        $steps = $errors = [];

        foreach ($rows as $i => $row) {
            $isPage = ($row['type'] ?? 'page') === 'page';
            $value = trim((string) ($row[$isPage ? 'page' : 'action'] ?? ''));
            if ($value === '') {
                continue;
            }
            if ($isPage) {
                $value = PathPattern::normalise($value, $site->host);
                if (mb_strlen($value) > 255) {
                    $errors["steps.{$i}.page"] = 'Adressen er for lang.';
                }
                $steps[] = ['kind' => FunnelStep::PAGE, 'value' => $value, 'goal_id' => null];

                continue;
            }
            [$source, $name] = explode(':', $value, 2) + [1 => ''];
            $goal = $source === 'goal' ? $goals->get((int) $name) : null;
            if ($goal instanceof Goal) {
                $steps[] = ['kind' => FunnelStep::PAGE, 'value' => '', 'goal_id' => $goal->id];
            } elseif ($source === 'event' && isset($events[$name])) {
                $steps[] = ['kind' => FunnelStep::EVENT, 'value' => $name, 'goal_id' => null];
            } else {
                $errors["steps.{$i}.action"] = 'Velg en handling fra lista.';
            }
        }

        if (! $errors && count($steps) < Funnels::MIN_STEPS) {
            $errors['steps'] = 'Velg minst to steg.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $steps;
    }
}
