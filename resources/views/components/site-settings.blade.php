{{-- One page of the settings for a site, with the menu between them on the left. --}}
@props(['title', 'site'])
@php
    $pages = ['settings' => 'Nettstedet', 'settings.tracking-code' => 'Sporingskode', 'settings.leads' => 'Hva som telles'];
    if ($site->searchConnection || App\Search\SearchConsole::isConfigured()) {
        $pages['settings.google'] = 'Søkeord fra Google';
    }
    $pages += ['settings.sharing' => 'Del statistikken', 'settings.public' => 'Offentlig statistikk'];
@endphp
<x-app :title="$title.' · Innstillinger'" :site="$site">
    <div class="head"><h1>Innstillinger</h1></div>

    <div class="settings">
        <nav class="side-nav" aria-label="Innstillinger">
            @foreach ($pages as $route => $label)
                <a href="{{ route($route, $site) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div>{{ $slot }}</div>
    </div>
</x-app>
