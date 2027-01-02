@foreach (query_fields($except) as $name => $value)
    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
@endforeach
