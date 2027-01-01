{{-- Small bars over time for one row in a list. --}}
@php
    $step = ['minutes' => App\Support\Period::MINUTES.' minutter', 'hour' => 'time', 'day' => 'dag', 'week' => 'uke', 'month' => 'måned', 'year' => 'år'][$bucket];
    $top = collect($points)->sortByDesc('value')->first();
@endphp
@if (count($points) > 1 && $top['value'] > 0)
    <figure class="mini">
        <figcaption><span>{{ $unit }} per {{ $step }}</span> <output data-tip-text>Mest: {{ tall($top['value']) }} {{ $top['label'] }}</output></figcaption>
        <div class="mini-bars" role="img" aria-label="{{ $unit }} per {{ $step }}. Mest: {{ tall($top['value']) }} {{ $top['label'] }}.">
            @foreach ($points as $point)
                <span data-tip="{{ $point['value'] === null ? '' : ucfirst($point['label']).': '.tall($point['value']) }}"><i style="height: {{ round($point['value'] / $top['value'] * 100, 1) }}%"></i></span>
            @endforeach
        </div>
        <div class="mini-axis" aria-hidden="true"><span>{{ $points[0]['short'] }}</span><span>{{ end($points)['short'] }}</span></div>
    </figure>
@endif
