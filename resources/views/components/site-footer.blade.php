{{-- The foot of every page with our own name on it. `places` adds the link that DB-IP asks for on pages showing their data. --}}
@props(['places' => false])
@php
    $contact = config('kundevink.contact_email');
    $provider = config('kundevink.provider');
    $columns = [
        config('app.name') => array_filter([
            'Slik virker det' => route('landing').'#how',
            'For webbyråer' => route('landing').'#agencies',
            'Pris' => ! in_array(null, config('kundevink.prices'), true) ? route('landing').'#pricing' : null,
            auth()->check() ? 'Til dashbordet' : 'Logg inn' => auth()->check() ? route('home') : route('login'),
        ]),
        'Hjelp' => [
            'Kom i gang' => route('help.section', 'getting-started'),
            'Forstå dashbordet' => route('help.section', 'dashboard'),
            'Kundevink og hendelser' => route('help.section', 'events'),
            'Når noe ikke virker' => route('help.section', 'troubleshooting'),
            'All hjelp' => route('help'),
        ],
        'Personvern' => array_filter([
            'Personvern' => route('privacy'),
            'Vilkår' => config('kundevink.provider.name') ? route('terms') : null,
            'Hva vi leser og lagrer' => route('help.article', ['privacy', 'what-we-collect']),
            'Stedsdata: DB-IP' => $places ? 'https://db-ip.com' : null,
        ]),
    ];
@endphp
<footer class="site-foot">
    <div>
        <div class="about">
            <x-logo />
            <p>Statistikk som viser hva nettsiden gir deg.</p>
            <p>Lagret i Norge, på servere fra et finsk selskap.</p>
            <p class="made"><img src="/icons/flags/no.svg" alt="" width="20" height="15">Laget i Bergen</p>
            @if ($provider['name'])<p class="company">{{ $provider['name'] }}<br>Org.nr. {{ $provider['number'] }}</p>@endif
            @if ($contact)<p><a href="mailto:{{ $contact }}">{{ $contact }}</a></p>@endif
        </div>
        @foreach ($columns as $heading => $links)
            <nav aria-label="{{ $heading }}">
                <h2>{{ $heading }}</h2>
                <ul>@foreach ($links as $text => $url)<li><a href="{{ $url }}">{{ $text }}</a></li>@endforeach</ul>
            </nav>
        @endforeach
    </div>
</footer>
