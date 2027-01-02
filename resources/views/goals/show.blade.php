{{-- One goal: how often it was reached, and how the visitors got there. --}}
@php
    $title = App\Support\Format::action($row->name);
    $when = fn (string $time) => Carbon\Carbon::parse($time)->timezone($site->timezone)->locale('nb')->isoFormat('ddd D. MMM [kl.] HH.mm');
    $manages = auth()->user()->manages($site);
    $periodQuery = array_filter(request()->only(['period', 'from', 'to']), is_string(...));
@endphp
<x-app :title="$title" :site="$site">
    <div class="head">
        <div>
            <x-back href="{{ route('goals', ['site' => $site] + $periodQuery) }}">Alle mål</x-back>
            <h1>{{ $title }} @if ($row->isLead)<span class="tag goal-mark">Kundevink</span>@endif</h1>
            <p>{{ App\Stats\GoalStats::condition($row->name, $row->goal) }}. {{ $row->isLead || $row->goal?->isPage() ? 'Telles én gang per besøk.' : ($row->isLead === null ? 'Koden på nettsiden avgjør om det er et kundevink.' : 'Telles hver gang, og er ikke et kundevink.') }}
                @if ($manages && $row->goal)<a href="{{ route('goals.edit', [$site, $row->goal]) }}">Endre målet</a>@elseif ($manages && in_array($row->name, App\Stats\ActionRules::AUTOMATIC, true))<a href="{{ route('settings.leads', $site) }}">Velg om det teller som kundevink</a>@endif</p>
        </div>
        <div class="controls">@include('partials.period', ['compare' => false])</div>
    </div>
    @include('partials.filters')

    <section class="card">
        <dl class="goal-figures">
            <div><dt>Antall</dt><dd><strong class="marker">{{ num($row->count) }}</strong>@if ($change) <span @class(['small', 'up' => $change['up'] === true, 'down' => $change['up'] === false])>{{ $change['text'] }}</span>@endif @if ($row->before !== null)<span class="small muted">før: {{ num($row->before) }}</span>@endif</dd></div>
            <div><dt>Andel av besøkene</dt><dd><strong>{{ App\Support\Format::percent($row->share, 1) }}</strong></dd></div>
            @if ($journeys->isNotEmpty())
                <div><dt>Sider på veien, vanligvis</dt><dd><strong>{{ num($journeys->map(fn ($journey) => count($journey->steps))->median()) }}</strong></dd></div>
                <div><dt>Tid til målet, vanligvis</dt><dd><strong>{{ App\Support\Format::duration($journeys->median('seconds')) }}</strong></dd></div>
            @endif
        </dl>
        <div class="row-more warm">@include('partials.mini-bars', ['unit' => 'Antall', 'bucket' => $period->bucket()])
            @if ($row->count === 0)<p class="muted">Ingen har nådd målet i perioden.</p>@endif</div>
    </section>

    @if ($journeys->isNotEmpty())
        <section class="card">
            <h2>Veiene til målet</h2>
            <p class="muted">Sidene de åpnet før de nådde målet, i rekkefølge. De vanligste veiene står først.</p>
            <table class="bars warm routes">
                <thead><tr><th scope="col">Vei</th><th scope="col" class="num">Besøk</th><th scope="col" class="num">Andel</th></tr></thead>
                <tbody>
                    @foreach ($routes as $route)
                        <tr style="--w: {{ round($route->count / $routes[0]->count * 100, 1) }}%">
                            <th scope="row">@include('goals.steps', ['steps' => $route->steps])</th>
                            <td class="num"><strong>{{ num($route->count) }}</strong></td>
                            <td class="num">{{ App\Support\Format::percent($route->count / $journeys->count()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($journeys->count() >= App\Stats\GoalStats::MAX_JOURNEYS)<p class="small muted">Regnet ut fra de siste {{ num($journeys->count()) }} besøkene som nådde målet.</p>@endif
        </section>

        <div class="grid">
            @include('goals.split', ['split' => $origins, 'title' => 'Hvor de kom fra'])
            <section class="card" style="gap: 10px">
                <h2>{{ $row->goal?->isPage() ? 'Siste side før målet' : 'Siden det skjedde på' }}</h2>
                <div class="scroll"><table class="bars warm">
                    <thead><tr><th scope="col">Side</th><th scope="col" class="num">Besøk</th><th scope="col" class="num">Andel</th></tr></thead>
                    <tbody>
                        @foreach ($lastPages as $path => $count)
                            <tr style="--w: {{ round($count / $lastPages->max() * 100, 1) }}%">
                                <th scope="row" title="{{ $path }}">{{ $path === '' ? 'Kom rett hit' : $titles[$path] }}</th>
                                <td class="num"><strong>{{ num($count) }}</strong></td>
                                <td class="num">{{ App\Support\Format::percent($count / $journeys->count()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            </section>
            @include('goals.split', ['split' => $visitors, 'title' => 'Hvem som når målet'])
        </div>

        <section class="card">
            <h2>Siste som nådde målet</h2>
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Når</th><th scope="col">Veien dit</th><th scope="col">Kom fra</th><th scope="col">Enhet</th><th scope="col" class="num">Tid til målet</th></tr></thead>
                <tbody>
                    @foreach ($latest as $journey)
                        <tr class="open">
                            <th scope="row" class="nowrap"><a href="{{ ($journey->is_lead ? route('leads.show', [$site, $journey->day, $journey->id] + $periodQuery) : route('visits.show', [$site, $journey->day, $journey->visit_id] + $periodQuery)) }}">{{ $when($journey->occurred_at) }}</a></th>
                            <td data-label="Veien dit">@include('goals.steps', ['steps' => $journey->steps])</td>
                            <td data-label="Kom fra">{{ App\Support\Format::value('referrer', $journey->source) }}</td>
                            <td data-label="Enhet" class="nowrap"><span class="device"><x-visit-symbols :row="$journey" />{{ App\Support\Format::value('device', $journey->device) }}</span></td>
                            <td data-label="Tid til målet" class="num">{{ App\Support\Format::duration($journey->seconds) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($row->isLead && $row->count > $latest->count())<p><a href="{{ route('leads', ['site' => $site, 'filter' => ['lead' => $row->name] + $filters] + $periodQuery) }}">Se alle</a></p>@endif
        </section>
    @endif
    <p class="small muted">Veien dit gjelder det ene besøket. Kom noen tilbake en annen dag, vet vi ikke at det er den samme.</p>
</x-app>
