@props(['account' => null, 'href' => null])
@if ($account?->isAgency())
    <a href="{{ $href ?? '#' }}" class="logo">@if ($account->logo_path)<img src="{{ Storage::disk('public')->url($account->logo_path) }}" alt="{{ $account->name }}">@else{{ $account->name }}@endif</a>
@else
    <a href="{{ $href ?? route('landing') }}" class="logo" aria-label="Kundevink">Kunde<span class="marker">vink</span></a>
@endif
