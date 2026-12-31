@php($shared ??= false)
<x-app :title="$site->name" :site="$site" :shared="$shared" :live="$live">
    <h1 class="sr-only">Dashbord for {{ $site->name }}</h1>

    @if (! $site->first_hit_at)
        <section class="card">
            <h2>Vi venter på det første besøket</h2>
            @if (auth()->user()?->manages($site))
                <p>Legg inn sporingskoden på {{ $site->domain }}, og åpne siden i en ny fane. Tallene kommer her i løpet av et halvt minutt.</p>
                <x-code :code="$site->snippet()" />
                <p><a href="{{ route('settings', $site) }}">Se hvordan du legger den inn</a></p>
            @else
                <p>Tallene kommer her så snart {{ $site->account->name }} har koblet til nettsiden.</p>
            @endif
        </section>
    @endif

    <div class="controls">
        <a class="btn plain" href="{{ view_url() }}" aria-label="Oppdater"><x-icon name="refresh" /></a>
        <details class="menu">
            <summary class="btn plain"><x-icon name="search" />Filter</summary>
            <div class="drop">
                <form class="stack" method="get" onsubmit="this.v.name = 'filter[' + this.d.value + ']'; this.d.disabled = true">
                    @include('partials.keep-query', ['except' => ['page']])
                    <div class="field"><label for="filter-d">Vis bare besøk der</label>
                        <select id="filter-d" name="d">
                            @foreach (App\Stats\Dimension::LABELS as $key => $labels)
                                @continue(in_array($key, ['land', 'sprak', 'kundevink', 'hendelse']))
                                <option value="{{ $key }}">{{ App\Stats\Dimension::label($key) }}</option>
                            @endforeach
                        </select></div>
                    <div class="field"><label for="filter-v">er nøyaktig</label><input id="filter-v" name="v" required placeholder="/priser"></div>
                    <button class="btn">Bruk filteret</button>
                    <p class="small muted">Du kan også trykke på en rad i tabellene under.</p>
                </form>
            </div>
        </details>
        @if (! $shared && auth()->user()->manages($site))<a class="btn plain" href="{{ route('settings', $site) }}#del">Del</a>@endif
        @unless ($shared)
            <details class="menu">
                <summary class="btn plain">Lagrede visninger</summary>
                <div class="drop">
                    @forelse ($savedViews as $view)
                        <div style="display: flex">
                            <a href="{{ route('dashboard', ['site' => $site] + $view->query) }}">{{ $view->name }}</a>
                            @if (auth()->user()->manages($site))
                                <form method="post" action="{{ route('views.destroy', [$site, $view]) }}">@csrf @method('delete')<button class="btn plain" aria-label="Slett visningen {{ $view->name }}"><x-icon name="close" /></button></form>
                            @endif
                        </div>
                    @empty
                        <p class="empty small">Ingen lagrede visninger ennå.</p>
                    @endforelse
                    @if (auth()->user()->manages($site))
                        <hr>
                        <form class="stack" method="post" action="{{ route('views.store', $site) }}">
                            @csrf
                            <input type="hidden" name="query" value="{{ http_build_query(App\Http\Controllers\DashboardController::viewQuery(request())) }}">
                            <x-field name="name" id="view-name" label="Lagre det du ser nå som" maxlength="80" required />
                            <button class="btn">Lagre visningen</button>
                        </form>
                    @endif
                </div>
            </details>
        @endunless
        <div class="end">@include('partials.period', ['compare' => true])</div>
    </div>

    @include('partials.filters')

    <section class="card" data-chart data-metric="{{ $metric }}" aria-label="Nøkkeltall">
        <div class="figures" role="tablist" aria-label="Velg nøkkeltall">
            @foreach ($chart['metrics'] as $item)
                <button class="figure" role="tab" data-metric="{{ $item['id'] }}" data-label="{{ $item['label'] }}" aria-controls="graf"
                    aria-selected="{{ $item['id'] === $metric ? 'true' : 'false' }}" tabindex="{{ $item['id'] === $metric ? 0 : -1 }}">
                    <span class="name">{{ $item['label'] }}</span>
                    <span class="numbers">
                        <span class="total">@if ($item['id'] === 'kundevink')<span class="marker">{{ $item['total'] }}</span>@else{{ $item['total'] }}@endif</span>
                        @if ($item['previous'] !== null)
                            <span class="change">
                                @if ($item['change'])<span @class(['up' => $item['change']['up'] === true, 'down' => $item['change']['up'] === false])>{{ $item['change']['text'] }}</span>@endif
                                <span><span class="sr-only">Før: </span>{{ $item['previous'] }}</span>
                            </span>
                        @endif
                    </span>
                </button>
            @endforeach
        </div>
        <div class="legend">
            <span><i></i><span data-legend-now></span></span>
            @if ($chart['compare'])<span><i class="before"></i>{{ $chart['compare'] }}</span>@endif
            <span data-legend-dots><i class="dot"></i>Hver prikk er ett kundevink</span>
            <div class="end">
                <button class="btn plain" data-style="bars" aria-pressed="false" aria-label="Vis som søyler"><x-icon name="bars" /></button>
                <button class="btn plain" data-style="line" aria-pressed="true" aria-label="Vis som linje"><x-icon name="line" /></button>
            </div>
        </div>
        <div class="chart" id="graf" role="tabpanel" tabindex="0" aria-label="Graf for {{ mb_strtolower($period->label()) }}. Bruk piltastene for å lese tallene."><div class="plot"></div></div>
        <span class="sr-only" aria-live="polite" data-announce></span>
        <script type="application/json" data-points>@json(['points' => $chart['points'], 'compare' => $chart['compare']])</script>
    </section>

    @if ($tip)
        <aside class="tip"><strong>{{ $period->days() === 7 ? 'Ukas vink' : 'Et vink' }}</strong><p>{{ $tip }}</p>
            @unless ($shared)<a href="{{ route('reports', $site) }}#tidligere">Se tidligere vink</a>@endunless</aside>
    @endif

    <div class="grid panels">
        @foreach ($panels as $i => $panel)
            <section class="card" style="gap: 10px">
                <div class="tabs" role="tablist" data-panes aria-label="{{ App\Stats\Dimension::LABELS[array_key_first($panel)][1] }}">
                    @foreach ($panel as $dimension => $content)
                        <button role="tab" id="fane-{{ $dimension }}" aria-controls="rute-{{ $dimension }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ App\Stats\Dimension::LABELS[$dimension][1] }}</button>
                    @endforeach
                </div>
                @foreach ($panel as $dimension => $content)
                    <div role="tabpanel" id="rute-{{ $dimension }}" aria-labelledby="fane-{{ $dimension }}" @if (! $loop->first) hidden @endif>
                        @include('partials.bars', ['dimension' => $dimension, 'rows' => $content['rows']])
                        @if ($content['more'])<p style="padding: 6px 8px 0"><a href="{{ $detailsUrl($dimension) }}">Vis alle</a></p>@endif
                        @if ($dimension === 'kundevink' && $latest)
                            <p class="small muted" style="padding: 8px 8px 0">Siste: {{ mb_lcfirst(App\Support\Format::action($latest->name)) }} {{ Carbon\Carbon::parse($latest->occurred_at)->timezone(config('kundevink.timezone'))->locale('nb')->isoFormat('dddd D. MMMM [kl.] HH.mm') }} fra {{ $latest->path }}, kom fra {{ $latest->source }}. Vi lagrer ikke hvem det var.</p>
                        @endif
                        @if (in_array($dimension, ['by', 'land']) && $content['rows']->contains(fn ($row) => $row->value !== ''))
                            <p class="small muted" style="padding: 8px 8px 0">Omtrentlig sted. Data fra <a href="https://db-ip.com" rel="noopener">DB-IP</a>.</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
    <p class="small muted">En besøkende telles på nytt hver dag, fordi vi ikke kjenner igjen folk fra dag til dag. Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført.</p>
</x-app>
