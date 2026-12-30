{{-- Active filters and notes about what the numbers cover. --}}
@if ($filters)
    <div class="chips" aria-label="Aktive filtre">
        @foreach ($filters as $dimension => $value)
            <a class="chip" href="{{ view_url(['filter' => array_diff_key($filters, [$dimension => 1])]) }}" aria-label="Fjern filteret {{ App\Stats\Dimension::label($dimension) }}: {{ App\Support\Format::value($dimension, $value) }}">
                {{ App\Stats\Dimension::label($dimension) }}: <strong>{{ App\Support\Format::value($dimension, $value) }}</strong> <x-icon name="close" />
            </a>
        @endforeach
        @if (count($filters) > 1)<a class="chip" href="{{ view_url(['filter' => null]) }}">Fjern alle</a>@endif
    </div>
@endif
@unless ($covered)
    <p class="notice warn">Enkeltbesøk slettes etter {{ config('kundevink.retention_days') }} dager. Her ser du derfor bare tall fra {{ App\Stats\SiteStats::rawSince()->locale('nb')->isoFormat('D. MMMM') }} og fram til i dag.</p>
@endunless
