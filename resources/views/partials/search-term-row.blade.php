{{-- One search term, opened: impressions and position over time. --}}
<div class="row-more">
    @if (count($points) < 2)
        <p class="muted">Google gir oss bare tall per dag. Velg en lengre periode for å se utviklingen.</p>
    @elseif (! array_filter(array_column($points, 'impressions')))
        <p class="muted">Ingen visninger i perioden.</p>
    @else
        @include('partials.term-lines')
    @endif
</div>
