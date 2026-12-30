@foreach (request()->except($except) as $key => $value)
    @if (is_array($value))
        @foreach ($value as $inner => $text)
            @if (! is_array($text))<input type="hidden" name="{{ $key }}[{{ $inner }}]" value="{{ $text }}">@endif
        @endforeach
    @else
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endif
@endforeach
