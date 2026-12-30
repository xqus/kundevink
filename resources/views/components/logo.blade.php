@props(['account' => null, 'href' => null])
@if ($account?->isAgency())
    <a href="{{ $href ?? '#' }}" class="logo">@if ($account->logo_path)<img src="{{ Storage::disk('public')->url($account->logo_path) }}" alt="{{ $account->name }}">@else{{ $account->name }}@endif</a>
@else
    {{-- Text until the new logo is drawn. "vink" is marked when the name contains it. --}}
    @php($parts = explode('vink', config('app.name'), 2))
    <a href="{{ $href ?? route('landing') }}" class="logo" aria-label="{{ config('app.name') }}">{{ $parts[0] }}@isset($parts[1])<span class="marker">vink</span>{{ $parts[1] }}@endisset</a>
@endif
