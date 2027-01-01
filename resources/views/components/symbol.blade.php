@props(['dimension', 'value'])
{{-- A flag or a logo next to its name in text, so it is hidden from screen readers. --}}
<img @class(['symbol', 'flag' => $dimension === 'country']) src="{{ App\Support\Symbol::url($dimension, $value) }}" alt="" width="20" height="20" loading="lazy">
