{{-- The frame around every page for people who are signed in, and for pages shared from the Monday email. --}}
@props(['title', 'site' => null, 'shared' => false, 'live' => null])
@php
    $user = $shared ? null : auth()->user();
    $brand = $site?->account ?? $user?->account;
    // An agency sees Kundevink. Its clients see the agency.
    $asClient = $site && ! $user?->manages($site);
@endphp
<x-base :title="$title.' · '.($asClient ? $brand->senderName() : 'Kundevink')">
    <a class="skip" href="#innhold">Hopp til innholdet</a>
    <div class="page">
        <header class="top">
            <x-logo :account="$asClient ? $brand : null" :href="$shared ? url()->current() : route('home')" />
            @if ($site)
                @if ($user && ($others = $user->visibleSites()->whereKeyNot($site->id)->limit(200)->get())->isNotEmpty())
                    <details class="menu">
                        <summary class="btn plain" style="font-size: 17px; font-weight: 600">{{ $site->domain }} <x-icon name="down" /></summary>
                        <div class="drop">
                            @foreach ($others as $other)
                                <a href="{{ route('dashboard', $other) }}">{{ $other->domain }}</a>
                            @endforeach
                            <hr>
                            <a href="{{ route('home') }}">Alle nettsteder</a>
                        </div>
                    </details>
                @else
                    <span style="font-size: 17px; font-weight: 600">{{ $site->domain }}</span>
                @endif
                @if ($live !== null)
                    <span class="live"><span @if (! $shared) data-live="{{ route('live', $site) }}" @endif>{{ tall($live) }} besøkende akkurat nå</span></span>
                @endif
            @endif
            @if ($user)
                <div class="end">
                    @if ($user->account?->isAgency())<a class="btn plain" href="{{ route('home') }}">Kontrollpanel</a>@endif
                    <form method="post" action="{{ route('account.theme') }}">
                        @csrf @method('patch')
                        <button class="btn plain" name="theme" value="{{ $user->theme === 'dark' ? 'light' : 'dark' }}">{{ $user->theme === 'dark' ? 'Lyst utseende' : 'Mørkt utseende' }}</button>
                    </form>
                    <a class="btn plain" href="{{ route('account') }}">Konto</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn plain">Logg ut</button></form>
                </div>
            @endif
        </header>

        @if ($site && $user)
            <nav class="nav" aria-label="Nettsted">
                @foreach (['dashboard' => 'Dashbord', 'kundevink' => 'Kundevink', 'visits' => 'Økter', 'reports' => 'Mandagsmail', 'settings' => 'Innstillinger'] as $route => $label)
                    @continue($route === 'settings' && ! $user->manages($site))
                    <a href="{{ route($route, $site) }}" @if (request()->routeIs($route) || ($route === 'dashboard' && request()->routeIs('details'))) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <main id="innhold" tabindex="-1">
            @if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
            {{ $slot }}
        </main>

        <footer class="foot">
            <span>Lagret i Norge, på servere fra et finsk selskap. Ingen informasjonskapsler på nettsiden din.</span>
            <a href="{{ route('privacy') }}">Personvern</a>
        </footer>
    </div>
</x-base>
