{{-- The foot of every page with our own name on it. `places` adds the link that DB-IP asks for on pages showing their data. --}}
@props(['places' => false])
@php
    $contact = config('kundevink.contact_email');
    $columns = [
        config('app.name') => array_filter([
            'Slik virker det' => route('landing').'#slik',
            'For webbyråer' => route('landing').'#byra',
            'Pris' => ! in_array(null, config('kundevink.prices'), true) ? route('landing').'#pris' : null,
            auth()->check() ? 'Til dashbordet' : 'Logg inn' => auth()->check() ? route('home') : route('login'),
        ]),
        'Hjelp' => [
            'Kom i gang' => route('help.section', 'kom-i-gang'),
            'Forstå dashbordet' => route('help.section', 'dashbordet'),
            'Kundevink og hendelser' => route('help.section', 'kundevink'),
            'Når noe ikke virker' => route('help.section', 'feilsoking'),
            'All hjelp' => route('help'),
        ],
        'Personvern' => array_filter([
            'Personvern' => route('privacy'),
            'Vilkår' => config('kundevink.provider.name') ? route('terms') : null,
            'Hva vi leser og lagrer' => route('help.article', ['personvern', 'hva-vi-leser-og-lagrer']),
            'Kontakt' => $contact ? 'mailto:'.$contact : null,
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
            <p class="made"><img src="/ikoner/flagg/no.svg" alt="" width="20" height="15">Laget i Bergen</p>
        </div>
        @foreach ($columns as $heading => $links)
            <nav aria-label="{{ $heading }}">
                <h2>{{ $heading }}</h2>
                <ul>@foreach ($links as $text => $url)<li><a href="{{ $url }}">{{ $text }}</a></li>@endforeach</ul>
            </nav>
        @endforeach
    </div>
</footer>
