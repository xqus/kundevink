@php
    $open = config('kundevink.registration');
    $contact = config('kundevink.contact_email');
    $start = $open ? route('register') : ($contact ? 'mailto:'.$contact : route('login'));
    $startText = $open ? 'Kom i gang' : ($contact ? 'Ta kontakt' : 'Logg inn');
    $prices = config('kundevink.prices');
    $showPrices = ! in_array(null, $prices, true);
    $agency = $contact ? 'mailto:'.$contact : ($open ? route('register', ['for' => 'byra']) : route('login'));
@endphp
<x-base :canonical="canonical(route('landing'))" :title="config('app.name').': se hvor mange kunder nettsiden gir deg'" :description="'Nettstatistikk for små bedrifter. '.config('app.name').' teller hvor mange som trykker på telefonnummeret eller e-posten og sender skjema, og forteller det på vanlig norsk hver mandag.'">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <a class="skip" href="#innhold">Hopp til innholdet</a>
    <div class="landing">
        <header class="top">
            <x-logo />
            <nav aria-label="Meny">
                <a href="#dashbord">Dashbordet</a>
                <a href="#slik">Slik virker det</a>
                <a href="#byra">For byråer</a>
                @if ($showPrices)<a href="#pris">Pris</a>@endif
                <a href="{{ route('help') }}">Hjelp</a>
                <a class="btn" href="{{ route('login') }}">Logg inn</a>
            </nav>
        </header>

        <main id="innhold" style="display: contents">
            <section class="hero">
                <div>
                    <h1>Se hvor mange kunder nettsiden <span class="marker">faktisk</span> gir deg.</h1>
                    <p class="lead">{{ config('app.name') }} teller hvor mange som trykket på telefonnummeret, trykket på e-posten eller sendte et skjema, og hvor de kom fra. Hver mandag får du svaret på vanlig norsk.</p>
                    <div class="controls"><a class="btn" href="{{ $start }}">{{ $startText }}</a><a class="btn plain" href="#dashbord">Se dashbordet</a></div>
                    <p class="muted" style="font-size: 14px">Lagret i Norge, på servere fra et finsk selskap. Ingen informasjonskapsler.</p>
                </div>
                <div class="card sample">
                    <span class="small muted">Mandagsmailen, med oppdiktede tall</span>
                    <p class="display">God mandag! <span class="marker">7 kunder</span> tok kontakt forrige uke.</p>
                    <div class="thirds"><div><b>4</b>trykket på telefonnummer</div><div><b>2</b>sendte skjema</div><div><b>1</b>trykket på e-post</div></div>
                    <div class="tip" style="padding: 14px 16px; border-radius: 10px"><p style="font-size: 14px"><strong>Ukas vink:</strong> Siden «Bytte varmtvannsbereder» får besøk, men ingen tar kontakt derfra. Prøv å vise telefonnummeret ved siden av overskriften.</p></div>
                </div>
            </section>

            <section id="dashbord">
                <h2>All statistikken, med kundene tegnet inn.</h2>
                <p class="muted">Besøkende, sider, kilder og enheter slik du kjenner det fra andre verktøy. Forskjellen er at hvert kundevink vises som en prikk i grafen og som en egen kolonne overalt.</p>
                <img class="shot" src="/bilder/dashbord.png" width="2560" height="1680" loading="lazy" alt="Dashbordet i {{ config('app.name') }} med nøkkeltall, en kurve over besøkende der hvert kundevink er en prikk, og tabeller over sider og henvisere.">
                <p class="small muted" style="font-size: 14px">Eksempel med oppdiktede tall. Mørkt utseende kan slås på av dem som vil.</p>
            </section>

            <section id="slik">
                <h2>Besøkstall sier hvor mange som var innom. Kundevink sier hvor mange som tok kontakt.</h2>
                <div class="columns">
                    <div class="card"><h3>1. Legg inn én linje</h3><p class="muted">Lim inn en kodelinje på nettsiden, eller la byrået ditt gjøre det.</p></div>
                    <div class="card"><h3>2. Vi teller henvendelsene</h3><p class="muted">Trykk på telefonnummer og e-post og sendte skjemaer telles automatisk. Du kan merke hvilken som helst knapp eller lenke selv.</p></div>
                    <div class="card"><h3>3. Les mandagsmailen</h3><p class="muted">Én kort e-post i uka: hvor mange som tok kontakt, hvor de kom fra, og ett vink om hva du kan gjøre bedre.</p></div>
                </div>
            </section>

            <section class="columns">
                <div class="card deep">
                    <h2>Ingen informasjonskapsler. Ingen lagrede IP-adresser.</h2>
                    <p>Vi lagrer ikke hvem de besøkende er, bare hva som skjedde. Alt ligger i Norge, på servere fra et finsk selskap. <a href="{{ route('privacy') }}" style="color: inherit">Les hvordan det virker</a></p>
                </div>
                <div class="card" id="byra">
                    <h2>For webbyråer: rapporten går ut i deres navn.</h2>
                    <p class="muted">Kundene ser logoen deres hver mandag, og hvor mange henvendelser nettsiden dere laget gir. Dere får alle kundene i ett kontrollpanel. Vi tar ikke kontakt med kundene deres for å selge direkte.</p>
                </div>
            </section>

            @if ($showPrices)
            <section id="pris">
                <h2>Pris</h2>
                <div class="columns" style="max-width: 760px">
                    <div class="card"><h3>For bedriften</h3><p class="price">{{ tall($prices['business']) }} kr <small>per måned</small></p><p class="muted">Ett nettsted, full statistikk og mandagsmail.</p><a class="btn" href="{{ $start }}">{{ $startText }}</a></div>
                    <div class="card"><h3>For byrået</h3><p class="price">{{ tall($prices['agency']) }} kr <small>per måned</small></p><p class="muted">Opptil {{ $prices['agency_sites'] }} nettsteder, og rapporter med byråets navn og logo.</p><a class="btn outline" href="{{ $agency }}">{{ $contact ? 'Ta kontakt' : $startText }}</a></div>
                </div>
            </section>
            @endif
        </main>

        <footer class="foot" style="border-top: 1px solid var(--selected-line); padding-top: 24px">
            <span>{{ config('app.name') }} er laget i Bergen.</span>
            <span><a href="{{ route('help') }}">Hjelp</a> · <a href="{{ route('privacy') }}">Personvern</a>@if ($contact) · <a href="mailto:{{ $contact }}">Kontakt</a>@endif</span>
        </footer>
    </div>
</x-base>
