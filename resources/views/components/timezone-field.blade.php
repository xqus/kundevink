{{-- With "detect", the browser's own time zone is chosen when the page opens. --}}
@props(['value', 'detect' => false])
@php($chosen = old('timezone', $value))
<div class="field">
    <label for="timezone">Tidssone</label>
    <select id="timezone" name="timezone" aria-describedby="timezone-info" @if ($detect && ! old('timezone')) data-detect-timezone @endif @error('timezone') aria-invalid="true" @enderror>
        @foreach (App\Support\TimeZones::choices() as $region => $zones)
            <optgroup label="{{ $region }}">
                @foreach ($zones as $zone => [$city, $older])
                    <option value="{{ $zone }}" @if ($older !== $zone) data-older="{{ $older }}" @endif @selected($zone === $chosen)>{{ $city }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @error('timezone')
        <span class="error" id="timezone-info">{{ $message }}</span>
    @else
        <span class="hint" id="timezone-info">{{ $slot }}</span>
    @enderror
</div>
