{{-- One funnel: how many visits reached each step, and where the rest left. --}}
@php($name = fn (App\Models\FunnelStep $step) => $step->kind === App\Models\FunnelStep::PAGE && ! $step->goal ? $titles[$step->pattern()] : $step->label())
<x-app :title="$funnel->name" :site="$site">
    <div class="head">
        <div>
            <x-back href="{{ route('funnels', ['site' => $site] + $query) }}">Alle trakter</x-back>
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
        @php($startedBefore = $result->before !== null ? $result->steps->first()->before->visits : null)
        @php($startedChange = $startedBefore === null || $period->isOnlyToday() ? null : App\Stats\Chart::change('visits', $result->started, $startedBefore))
        <dl class="funnel-summary">
            <div>
                <dt>Startet</dt>
                <dd><strong>{{ num($result->started) }}</strong> <span class="muted">besøk</span>@if ($startedChange) <span @class(['small', 'up' => $startedChange['up'] === true, 'down' => $startedChange['up'] === false])>{{ $startedChange['text'] }}</span>@endif</dd>
                <dd class="small muted">tok det første steget{{ $startedBefore !== null ? '. Før: '.num($startedBefore) : '' }}</dd>
            </div>
            <div>
                <dt>Kom gjennom</dt>
                <dd><strong class="marker">{{ App\Support\Format::percent($result->rate, 1) }}</strong>@if ($result->change) <span @class(['small', 'up' => $result->change['up'] === true, 'down' => $result->change['up'] === false])>{{ $result->change['text'] }}</span>@endif</dd>
                <dd class="small muted">{{ num($result->completed) }} av {{ num($result->started) }} besøk tok alle stegene{{ $result->before !== null ? '. Før: '.App\Support\Format::percent($result->before, 1) : '' }}</dd>
            </div>
            <div>
                <dt>Størst frafall</dt>
                @if ($result->started === 0)
                    <dd class="muted">Ingen besøk tok det første steget i perioden.</dd>
                @elseif ($result->worst)
                    @php($reached = $result->worst->lost + $result->worst->visits)
                    <dd><strong class="where">Før «{{ $name($result->worst->step) }}»</strong></dd>
                    <dd class="small muted">{{ num($result->worst->lost) }} av {{ num($reached) }} besøk kom ikke dit ({{ App\Support\Format::percent($result->worst->lost / $reached, 1) }})</dd>
                @else
                    <dd class="muted">Ingen falt fra i perioden.</dd>
                @endif
            </div>
        </dl>
        @include('funnels.steps', ['steps' => $result->steps])
    </section>

    @if (collect($points)->sum('value') > 0 && count($points) > 1)
        <section class="card">
            <h2>Kom gjennom over tid</h2>
            <div class="row-more warm">@include('partials.mini-bars', ['unit' => 'Besøk', 'bucket' => $period->bucket()])</div>
        </section>
    @endif
    <p class="small muted">Alle stegene må skje i samme besøk, men andre ting kan skje imellom. Kommer noen tilbake en annen dag, vet vi ikke at det er den samme. <a href="{{ route('help.article', ['events', 'funnels']) }}">Slik virker trakter</a></p>
</x-app>
