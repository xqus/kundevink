{{-- One search term, opened: clicks and impressions over time. --}}
<div class="row-more">
    @foreach (['clicks' => 'Klikk', 'impressions' => 'Visninger'] as $key => $unit)
        @include('partials.mini-bars', ['points' => array_map(fn ($point) => ['value' => $point[$key]] + $point, $points)])
    @endforeach
    @if (count($points) < 2)<p class="muted">Google gir oss bare tall per dag. Velg en lengre periode for å se utviklingen.</p>@endif
</div>
