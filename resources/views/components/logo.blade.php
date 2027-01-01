@props(['account' => null, 'href' => null])
@if ($account?->hasWhiteLabel())
    <a href="{{ $href ?? '#' }}" class="logo">@if ($account->logo_path)<img src="{{ Storage::disk('public')->url($account->logo_path) }}" alt="{{ $account->name }}">@else{{ $account->name }}@endif</a>
@else
    {{-- The wordmark is live text, so it follows the name in the config. "vink" gets the marker stroke. --}}
    @php($parts = explode('vink', config('app.name'), 2))
    <a href="{{ $href ?? route('landing') }}" class="logo" aria-label="{{ config('app.name') }}">{{ $parts[0] }}@isset($parts[1])<span class="marker">vink</span>{{ $parts[1] }}@endisset</a>
@endif
