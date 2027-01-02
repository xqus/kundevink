{{--
    Impressions and average position for one search term, as two lines with a scale each.
    The position is turned around, so that 1 is at the top.
--}}
@php
    $known = array_filter($points, fn ($point) => $point['known']);
    $placed = array_filter($points, fn ($point) => $point['position'] !== null);
    $most = collect($known)->sortByDesc('impressions')->first();
    $best = collect($placed)->sortBy('position')->first();
    $size = 10 ** floor(log10($most['impressions']));
    // Both scales have a whole number in the middle.
    $top = collect([1, 2, 4, 6, 8, 10])->map(fn ($step) => (int) ($step * $size))->first(fn ($max) => $max >= $most['impressions'] && $max % 2 === 0);
    $worst = collect($placed)->max('position');
    $bottom = collect([3, 5, 11, 21, 31, 51, 101])->first(fn ($max) => $max >= $worst) ?? (int) ceil($worst / 100) * 100 + 1;

    $x = fn (int $index) => round(($index + 0.5) / count($points) * 1000, 1);
    $views = array_map(fn ($point) => round(100 - $point['impressions'] / $top * 100, 1), $known);
    $places = array_map(fn ($point) => round(($point['position'] - 1) / ($bottom - 1) * 100, 1), $placed);
    // A gap in the days starts the line again.
    $line = fn (array $heights) => collect($heights)->map(fn ($y, $index) => (isset($heights[$index - 1]) ? 'L' : 'M').$x($index).' '.$y)->implode(' ');
    $alone = fn (array $heights) => array_filter($heights, fn ($index) => ! isset($heights[$index - 1]) && ! isset($heights[$index + 1]), ARRAY_FILTER_USE_KEY);
    $dots = fn (array $heights) => collect(count($points) <= 14 ? $heights : $alone($heights))->map(fn ($y, $index) => 'M'.$x($index).' '.$y.'h.01')->implode('');

    $step = App\Support\Format::step($bucket);
    $missing = count($points) - count($known);
    $summary = 'Flest visninger: '.num($most['impressions']).' ('.$most['short'].'). Best plassering: '.num($best['position'], 1).' ('.$best['short'].').';
@endphp
<figure class="mini term-lines">
    <output data-tip-text>{{ $summary }}</output>
    <figcaption>
        <span><svg class="key" viewBox="0 0 26 8" aria-hidden="true"><path class="views" d="M1 4H25"/><path class="views dots" d="M13 4h.01"/></svg> Visninger per {{ $step }}</span>
        <span>Plassering, 1 er øverst <svg class="key" viewBox="0 0 26 8" aria-hidden="true"><path class="place" d="M1 4H25"/><path class="place dots" d="M13 4h.01"/></svg></span>
    </figcaption>
    <div class="lines" role="img" aria-label="Visninger og plassering per {{ $step }}. {{ $summary }}">
        <div class="scale" aria-hidden="true"><span>{{ num($top) }}</span><span>{{ num($top / 2) }}</span><span>0</span></div>
        <div class="area">
            <svg viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true">
                <path class="grid" d="M0 0H1000M0 50H1000M0 100H1000"/>
                <path class="views" d="{{ $line($views) }}"/>
                <path class="views dots" d="{{ $dots($views) }}"/>
                <path class="place" d="{{ $line($places) }}"/>
                <path class="place dots" d="{{ $dots($places) }}"/>
            </svg>
            @if ($missing)<div class="waiting" style="width: {{ round($missing / count($points) * 100, 2) }}%"></div>@endif
            <div class="strips">
                @foreach ($points as $point)
                    <span data-tip="{{ ucfirst($point['label']) }}: {{ $point['known'] ? num($point['impressions']).($point['impressions'] === 1 ? ' visning' : ' visninger').', '.num($point['clicks']).' klikk'.($point['position'] === null ? '' : ', plassering '.num($point['position'], 1)) : 'ikke klart hos Google ennå' }}"></span>
                @endforeach
            </div>
        </div>
        <div class="scale" aria-hidden="true"><span>1</span><span>{{ num(($bottom + 1) / 2) }}</span><span>{{ num($bottom) }}</span></div>
        <div class="mini-axis" aria-hidden="true"><span>{{ $points[0]['short'] }}</span><span>{{ end($points)['short'] }}</span></div>
    </div>
    @if ($missing)<p class="small muted"><i class="waiting" aria-hidden="true"></i> Ikke klart hos Google ennå</p>@endif
</figure>
