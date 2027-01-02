<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Stats\SiteStats;
use App\Stats\Totals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteController extends Controller
{
    private const SORTS = ['leads' => 'Flest kundevink', 'visitors' => 'Flest besøkende', 'change' => 'Størst nedgang først', 'name' => 'Navn'];

    /** One card for each site, for everyone with several of them. */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $sites = $user->visibleSites()->with('account.invoicePlan')->withCount(['clients', 'invitations', 'recipients' => fn ($query) => $query->whereNull('unsubscribed_at')])->get();

        $invitations = $user->siteInvitations()->with('site.account')->orderBy('sent_at')->get();
        $invitedByEmail = $user->hasInvitationInEmail();

        // With a single site there is nothing to choose between.
        if ($sites->count() === 1 && $invitations->isEmpty() && ! $invitedByEmail) {
            return redirect()->route('dashboard', $sites->first());
        }

        $lastSeen = DB::table('visits')->whereIn('site_id', $sites->modelKeys())
            ->groupBy('site_id')->selectRaw('site_id, max(last_seen_at) as seen')->pluck('seen', 'site_id');

        $rows = $sites->map(function (Site $site) use ($lastSeen) {
            if ($site->account->isClosed()) {
                return (object) ['site' => $site, 'now' => new Totals, 'before' => new Totals, 'curve' => [], 'status' => 'closed'];
            }
            $today = $site->today();
            $from = $today->copy()->subDays(13);
            $days = (new SiteStats($site))->byDay($from, $today);
            [$before, $now] = collect(range(0, 13))->map(fn (int $day) => $days[$from->copy()->addDays($day)->toDateString()] ?? new Totals)->chunk(7)->all();
            $sum = fn (Collection $week) => $week->reduce(fn (Totals $carry, Totals $day) => $carry->plus($day), new Totals);
            $seen = isset($lastSeen[$site->id]) ? Carbon::parse($lastSeen[$site->id]) : null;

            return (object) [
                'site' => $site,
                'now' => $sum($now),
                'before' => $sum($before),
                'curve' => $now->pluck('visitors')->values()->all(),
                'status' => match (true) {
                    $site->first_hit_at === null => 'waiting',
                    $seen === null || $seen->lt(now()->subDays(3)) => 'silent',
                    default => 'ok',
                },
            ];
        });

        $sort = is_string($request->input('sort')) && isset(self::SORTS[$request->input('sort')]) ? $request->input('sort') : 'leads';
        $rows = match ($sort) {
            'name' => $rows,
            'change' => $rows->sortBy(fn ($row) => $row->now->leads - $row->before->leads),
            'visitors' => $rows->sortByDesc(fn ($row) => [$row->now->visitors, $row->now->leads]),
            default => $rows->sortByDesc(fn ($row) => [$row->now->leads, $row->now->visitors]),
        };

        return view('sites.index', [
            'rows' => $rows->values(),
            'sort' => $sort,
            'sorts' => self::SORTS,
            'account' => $user->account,
            'invitations' => $invitations,
            'invitedByEmail' => $invitedByEmail,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $latest = $user->account->sites()->latest('id')->first();

        return view('sites.create', [
            // The first site is usually their own. After that, the choice made for the last one is the best guess.
            'wantsReport' => ! $latest || $latest->recipients()->where('email', $user->email)->whereNull('unsubscribed_at')->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['domain' => Site::normaliseDomain($request->string('domain')->toString())]);
        $data = $request->validate(self::rules());
        $user = $request->user();
        $report = $request->boolean('report');

        $site = DB::transaction(function () use ($user, $data, $report) {
            $site = $user->account->sites()->create($data);
            if ($report) {
                $site->recipients()->create(['name' => $user->name, 'email' => $user->email]);
            }

            return $site;
        });

        return redirect()->route('settings.tracking-code', $site)->with('status', 'Nettstedet er lagt til. Lim inn sporingskoden for å komme i gang.');
    }

    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'timezone' => 'sometimes|required|timezone',
            'domain' => ['required', 'string', 'max:255', 'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z0-9-]{2,}$|^localhost$/'],
        ];
    }
}
