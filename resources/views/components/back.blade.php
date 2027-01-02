{{-- The way back to the page above this one, as a small button. Goes over the heading. --}}
<a {{ $attributes->class('btn outline back') }}><x-icon name="back" /><span>{{ $slot }}</span></a>
