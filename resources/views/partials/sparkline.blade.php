{{-- A faint curve behind a card. The numbers stand as text on top, so it is hidden from screen readers. --}}
@if (($top = max($values)) > 0)
    @php
        $last = count($values) - 1;
        $line = implode(' ', array_map(fn ($value, $i) => round($i / $last * 100, 2).','.round(100 - $value / $top * 96, 2), $values, array_keys($values)));
    @endphp
    <svg class="sparkline" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,100 {{ $line }} 100,100" /><polyline points="{{ $line }}" /></svg>
@endif
