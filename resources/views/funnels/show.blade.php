{{-- One funnel: how many visits reached each step, and where the rest left. --}}
@php($name = fn (App\Models\FunnelStep $step) => $step->kind === App\Models\FunnelStep::PAGE && ! $step->goal ? $titles[$step->pattern()] : $step->label())
<x-app :title="$funnel->name" :site="$site">
    <div class="head">
        <div>
            <p><a href="{{ route('funnels', ['site' => $site] + $query) }}">Alle trakter</a></p>
            <h1>{{ $funnel->name }}</h1>
            <p>Besøk som tok stegene i rekkefølge.
                @if (auth()->user()->manages($site))<a href="{{ route('funnels.edit', [$site, $funnel]) }}">Endre trakten</a>@endif</p>
        </div>
        <div class="controls">@include('partials.filter-menu')@include('partials.period', ['compare' => true])</div>
    </div>
    @include('partials.filters')
    @if ($startsLate)
        <p class="notice warn">Trakten har tall fra {{ $startsLate->locale('nb')->isoFormat('D. MMMM YYYY') }}. Enkeltbesøkene fra før det var slettet da stegene ble valgt.</p>
    @endif

    <section class="card">
        <dl class="goal-figures">
            <div><dt>Kom gjennom</dt><dd><strong class="marker">{{ App\Support\Format::percent($result->rate, 1) }}</strong>@if ($result->change) <span @class(['small', 'up' => $result->change['up'] === true, 'down' => $result->change['up'] === false])>{{ $result->change['text'] }}</span>@endif @if ($result->before !== null)<span class="small muted">før: {{ App\Support\Format::percent($result->before, 1) }}</span>@endif</dd></div>
            <div><dt>Startet</dt><dd><strong>{{ num($result->started) }}</strong></dd></div>
            <div><dt>Kom til siste steg</dt><dd><strong>{{ num($result->completed) }}</strong></dd></div>
        </dl>
        @if ($result->started === 0)
            <p class="muted">Ingen besøk tok det første steget i perioden.</p>
        @elseif ($result->worst)
            <p>Flest falt fra før «{{ $name($result->worst->step) }}»: {{ num($result->worst->lost) }} av {{ num($result->worst->lost + $result->worst->visits) }} besøk kom ikke dit.</p>
        @endif
        <ol class="funnel">
            @foreach ($result->steps as $row)
                @php($page = $row->step->kind === App\Models\FunnelStep::PAGE ? $row->step->pattern() : null)
                <li style="--w: {{ round($row->share * 100, 2) }}%">
                    @if ($row->step->position > 1)
                        <p class="funnel-between small muted">@if ($row->kept !== null)<strong>{{ App\Support\Format::percent($row->kept, 1) }}</strong> gikk videre, {{ num($row->lost) }} falt fra @else Ingen kom så langt @endif</p>
                    @endif
                    <div class="funnel-name"><span class="funnel-number" aria-hidden="true">{{ $row->step->position }}</span><span><strong>{{ $name($row->step) }}</strong>@if ($page !== null && ($row->step->goal || $titles[$page] !== $page))<br><span class="small muted">{{ $page }}</span>@endif</span></div>
                    <div class="funnel-count"><strong>{{ num($row->visits) }}</strong> <span class="small muted">{{ App\Support\Format::percent($row->share, 1) }}</span></div>
                    <div class="funnel-bar" aria-hidden="true"><i></i></div>
                </li>
            @endforeach
        </ol>
    </section>

    @if (collect($points)->sum('value') > 0 && count($points) > 1)
        <section class="card">
            <h2>Kom gjennom over tid</h2>
            <div class="row-more warm">@include('partials.mini-bars', ['unit' => 'Besøk', 'bucket' => $period->bucket()])</div>
        </section>
    @endif
    <p class="small muted">Alle stegene må skje i samme besøk, men andre ting kan skje imellom. Kommer noen tilbake en annen dag, vet vi ikke at det er den samme. <a href="{{ route('help.article', ['events', 'funnels']) }}">Slik virker trakter</a></p>
</x-app>
