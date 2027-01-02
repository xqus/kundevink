{{-- Key figures and the curve. Expects $chart, $metric and $period. --}}
@php($style = ($choices['style'] ?? null) === 'bars' ? 'bars' : 'line')
<section class="card" data-chart data-metric="{{ $metric }}" data-chart-style="{{ $style }}" aria-label="Nøkkeltall">
    <div class="figures" role="tablist" aria-label="Velg nøkkeltall">
        @foreach ($chart['metrics'] as $item)
            <button class="figure" role="tab" data-metric="{{ $item['id'] }}" data-label="{{ $item['label'] }}" aria-controls="chart" @isset(App\Stats\Chart::HINTS[$item['id']]) title="{{ App\Stats\Chart::HINTS[$item['id']] }}" @endisset
                aria-selected="{{ $item['id'] === $metric ? 'true' : 'false' }}" tabindex="{{ $item['id'] === $metric ? 0 : -1 }}">
                <span class="name">{{ $item['label'] }}</span>
                <span class="numbers">
                    <span class="total">@if ($item['id'] === 'leads')<span class="marker">{{ $item['total'] }}</span>@else{{ $item['total'] }}@endif</span>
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
        @if ($chart['compare'])<span><i class="before"></i>{{ $chart['compare'] }}, {{ $chart['compareRange'] }}</span>@endif
        <span data-legend-dots hidden><i class="dot"></i>Hver prikk er ett kundevink</span>
        <div class="end">
            <button class="btn plain" data-style="bars" aria-pressed="{{ $style === 'bars' ? 'true' : 'false' }}" aria-label="Vis som søyler"><x-icon name="bars" /></button>
            <button class="btn plain" data-style="line" aria-pressed="{{ $style === 'line' ? 'true' : 'false' }}" aria-label="Vis som linje"><x-icon name="line" /></button>
        </div>
    </div>
    <div class="chart" id="chart" role="tabpanel" tabindex="0" aria-label="Graf for {{ mb_strtolower($period->label()) }}. Bruk piltastene for å lese tallene."><div class="plot"></div></div>
    <span class="sr-only" aria-live="polite" data-announce></span>
    <script type="application/json" data-points>@json(['points' => $chart['points'], 'compare' => $chart['compare']])</script>
</section>
