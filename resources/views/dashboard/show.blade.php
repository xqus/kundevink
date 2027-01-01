@php($shared ??= false)
<x-app :title="$site->name" :site="$site" :shared="$shared" :live="$live">
    <h1 class="sr-only">Dashbord for {{ $site->name }}</h1>

    @if (! $site->first_hit_at)
        <section class="card">
            <h2>Vi venter på det første besøket</h2>
            @if (auth()->user()?->manages($site))
                <p>Legg inn sporingskoden på {{ $site->host }}, og åpne siden i en ny fane. Tallene kommer her i løpet av et halvt minutt.</p>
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
                                @continue(in_array($key, ['land', 'sprak', 'kundevink', 'hendelse', 'meta']))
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

    @include('partials.chart')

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
                        @include('partials.expand', ['url' => $detailsUrl($dimension), 'title' => App\Stats\Dimension::LABELS[$dimension][1], 'more' => $content['rows']->isNotEmpty()])
                        @include('partials.bars', ['dimension' => $dimension, 'rows' => $content['rows'], 'sum' => App\Stats\Dimension::countsActions($dimension) ? $content['sum'] : null])
                        @if ($dimension === 'kundevink' && $latest)
                            <p class="small muted" style="padding: 8px 8px 0">Siste: {{ mb_lcfirst(App\Support\Format::action($latest->name)) }} {{ Carbon\Carbon::parse($latest->occurred_at)->timezone($site->timezone)->locale('nb')->isoFormat('D. MMM [kl.] HH.mm') }}. @unless ($shared)<a href="{{ route('kundevink.show', [$site, $latest->day, $latest->id]) }}">Se mer</a>@endunless</p>
                        @endif
                        @if (in_array($dimension, ['by', 'land']) && $content['rows']->contains(fn ($row) => $row->value !== ''))
                            <p class="small muted" style="padding: 8px 8px 0">Omtrentlig sted. Data fra <a href="https://db-ip.com" rel="noopener">DB-IP</a>.</p>
                        @endif
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
    @if ($search)
        <section class="card" id="sokeord" style="position: relative">
            <h2>Søkeord på Google</h2>
            @include('partials.expand', ['url' => $termsUrl, 'title' => 'Søkeord på Google', 'more' => $search['rows']->isNotEmpty()])
            @if ($search['lost'] && ! $shared && auth()->user()->manages($site))
                <p><span class="status silent">Google slipper oss ikke inn lenger, så det kommer ingen nye tall.</span> <a href="{{ route('settings', $site) }}#google">Koble til på nytt</a></p>
            @endif
            @include('partials.search-terms')
        </section>
    @endif
    @includeWhen($meta->isNotEmpty(), 'partials.meta')
    <dialog class="modal" id="liste" aria-labelledby="liste-tittel" data-list-dialog>
        <div class="map-head">
            <h2 id="liste-tittel" tabindex="-1" autofocus></h2>
            <form method="dialog" class="end"><button class="btn plain" aria-label="Lukk listen"><x-icon name="close" /></button></form>
        </div>
        <div data-body></div>
    </dialog>
    <p class="small muted">En besøkende telles på nytt hver dag, fordi vi ikke kjenner igjen folk fra dag til dag. Et trykk på telefonnummeret betyr ikke alltid at samtalen ble gjennomført.</p>
</x-app>
