{{-- The frame around every page for people who are signed in, and for pages shared from the Monday email. --}}
@props(['title', 'site' => null, 'shared' => false, 'live' => null])
@php
    $user = $shared ? null : auth()->user();
    $brand = $site?->account ?? $user?->account;
    // Those who own the site see the product. Those they share it with see their name, when they have white label.
    $asClient = $site && ! $user?->manages($site);
@endphp
<x-base :title="$title.' · '.($asClient ? $brand->senderName() : config('app.name'))">
    <a class="skip" href="#content">Hopp til innholdet</a>
    <div class="page">
        <header class="top">
            <x-logo :account="$asClient ? $brand : null" :href="$shared ? url()->current() : route('home')" />
            @if ($site)
                @if ($otherSites->isNotEmpty() || $user?->account_id)
                    <details class="menu site-menu">
                        <summary class="current-site" title="{{ $otherSites->isNotEmpty() ? 'Bytt nettsted' : 'Legg til nettsted' }}"><x-site-label :site="$site" /><x-icon name="switch" /></summary>
                        <div class="drop">
                            <a href="{{ route('dashboard', $site) }}" aria-current="true"><x-site-label :site="$site" /></a>
                            @foreach ($otherSites as $other)
                                <a href="{{ route('dashboard', $other) }}"><x-site-label :site="$other" /></a>
                            @endforeach
                            <hr>
                            @if ($otherSites->isNotEmpty())<a href="{{ route('home') }}">Alle nettsteder</a>@endif
                            @if ($user->account_id)<a href="{{ route('sites.create') }}">Legg til nettsted</a>@endif
                        </div>
                    </details>
                @else
                    <div class="current-site" title="{{ $site->name ?: $site->host }}"><x-site-label :site="$site" /></div>
                @endif
                @if ($live !== null)
                    @if ($shared)
                        <span class="live">{{ num($live) }} besøkende akkurat nå</span>
                    @else
                        <button type="button" class="btn plain live" aria-haspopup="dialog" data-open-map title="Se dem på kartet"><span data-live="{{ route('live', $site) }}">{{ num($live) }} besøkende akkurat nå</span></button>
                    @endif
                @endif
            @endif
            @if ($user)
                <div class="end">
                    @if ($severalSites || $invitationCount)<a class="btn plain" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Nettsteder @if ($invitationCount)<span class="tag" title="Du er invitert til å se et nettsted">{{ $invitationCount }}<span class="sr-only"> {{ $invitationCount === 1 ? 'invitasjon' : 'invitasjoner' }}</span></span>@endif</a>@endif
                    <details class="menu user-menu">
                        <summary class="btn plain" title="{{ $user->name }}"><span class="avatar" aria-hidden="true">{{ $user->initials() }}</span><span class="user-name"><span class="sr-only">Meny for </span>{{ $user->name }}</span> <x-icon name="down" /></summary>
                        <div class="drop">
                            <p class="who"><strong>{{ $user->name }}</strong><span class="small muted">{{ $user->email }}</span></p>
                            <hr>
                            <a href="{{ route('account') }}" @if (request()->routeIs('account')) aria-current="page" @endif><x-icon name="user" />Konto</a>
                            @if ($user->account_id)<a href="{{ route('company') }}" @if (request()->routeIs('company')) aria-current="page" @endif><x-icon name="company" />Firma</a>@endif
                            @if ($user->is_admin)<a href="{{ route('admin') }}" @if (request()->routeIs('admin*')) aria-current="page" @endif><x-icon name="customers" />Kundekontoer</a>@endif
                            <a href="{{ route('help') }}"><x-icon name="help" />Hjelp</a>
                            <form method="post" action="{{ route('account.theme') }}">
                                @csrf @method('patch')
                                <button class="item" name="theme" value="{{ $user->theme === 'dark' ? 'light' : 'dark' }}"><x-icon :name="$user->theme === 'dark' ? 'sun' : 'moon'" />{{ $user->theme === 'dark' ? 'Lyst utseende' : 'Mørkt utseende' }}</button>
                            </form>
                            <hr>
                            <form method="post" action="{{ route('logout') }}">@csrf<button class="item danger"><x-icon name="logout" />Logg ut</button></form>
                        </div>
                    </details>
                </div>
            @endif
        </header>

        @if ($site && $user)
            <nav class="nav" aria-label="Nettsted">
                @foreach (['dashboard' => ['Dashbord', 'dashboard'], 'leads' => ['Kundevink', 'wave'], 'goals' => ['Mål', 'target'], 'funnels' => ['Trakter', 'funnel'], 'visits' => ['Økter', 'route'], 'reports' => ['Mandagsmail', 'mail'], 'settings' => ['Innstillinger', 'settings']] as $route => [$label, $icon])
                    @continue($route === 'settings' && ! $user->manages($site))
                    <a href="{{ route($route, $site) }}" @class(['end' => $route === 'reports']) @if (request()->routeIs($route) || ($route === 'leads' && request()->routeIs('leads.show')) || ($route === 'goals' && request()->routeIs('goals.*')) || ($route === 'funnels' && request()->routeIs('funnels.*')) || ($route === 'settings' && request()->routeIs('settings.*')) || ($route === 'dashboard' && request()->routeIs('details', 'search-terms'))) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <main id="content" tabindex="-1" @if ($user) data-remember-url="{{ route('account.view') }}" data-token="{{ csrf_token() }}" data-address="{{ request()->attributes->get('full_address') }}" @endif>
            <x-toasts />
            {{-- Said on every page for the site, so that nobody mixes it up with their own. --}}
            @if ($user?->account_id && $site && ! $user->manages($site))
                <p class="shared-by small"><span class="tag">Delt med deg</span> {{ $brand->name }} deler dette nettstedet med deg. Du kan se tallene, men ikke endre noe.</p>
            @endif
            {{-- Only for those on the account itself. Never for the ones they share with. --}}
            @if ($user?->account?->isUnpaid() && ! request()->routeIs('admin*') && (! $site || $user->manages($site)))
                <p class="notice warn" id="payment">
                    @if ($user->account->isClosed())Dashbordet og mandagsmailen er stengt til vi har registrert betalingen. Besøkene telles fortsatt, og ingenting er slettet.
                    @else Hei! Vi kan ikke se at den siste fakturaen er betalt. Har du betalt de siste dagene, kan du se bort fra dette.
                    @endif
                    @if ($contact = config('product.contact_email'))Lurer du på noe, eller fant du ikke fakturaen? Skriv til <a href="mailto:{{ $contact }}">{{ $contact }}</a>, så ordner vi det.@endif
                </p>
            @endif
            @if (session('invitation_link'))
                <section class="card">
                    <h2>Lenke til den du inviterte</h2>
                    <p>Vi sender den også på e-post. Kommer den ikke fram, kan du sende den selv. Den virker i sju dager og kan brukes én gang.</p>
                    <x-code :code="session('invitation_link')" />
                </section>
            @endif
            {{ $slot }}
        </main>

        @if ($site && $live !== null && ! $shared)@include('partials.live-map')@endif
        {{-- White label leaves our name out here too. --}}
        @if ($asClient && $brand->hasWhiteLabel())
            <footer class="foot">
                <span>Vi tar vare på dem som besøker deg. Tallene ligger i Norge, og nettsiden din får ingen informasjonskapsler fra oss.</span>
                <span><a href="{{ route('help', ['reader' => 'client']) }}">Hjelp</a> · <a href="{{ route('privacy', ['reader' => 'client']) }}">Personvern</a>@if (config('product.provider.name')) · <a href="{{ route('terms', ['reader' => 'client']) }}">Vilkår</a>@endif · <a href="https://db-ip.com">Stedsdata: DB-IP</a></span>
            </footer>
        @endif
    </div>
    @unless ($asClient && $brand->hasWhiteLabel())<x-site-footer :places="$site !== null" />@endunless
</x-base>
