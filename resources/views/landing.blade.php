@php
    $open = config('product.registration');
    $contact = config('product.contact_email');
    $start = $open ? route('register') : '#waiting-list';
    $startText = $open ? 'Kom i gang' : 'Sett meg på ventelisten';
    $prices = config('product.prices');
    $showPrices = ! in_array(null, $prices, true);
@endphp
<x-base :canonical="canonical(route('landing'))" :title="config('app.name').': se hvor mange kunder nettsiden gir deg'" :description="'Nettstatistikk for små bedrifter. '.config('app.name').' teller hvor mange som trykker på telefonnummeret eller e-posten og sender skjema, og forteller det på vanlig norsk hver mandag.'">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <a class="skip" href="#content">Hopp til innholdet</a>
    <div class="landing">
        <header class="top">
            <x-logo />
            <nav aria-label="Meny">
                <a href="#dashboard">Dashbordet</a>
                <a href="#how">Slik virker det</a>
                <a href="#agencies">For byråer</a>
                @if ($showPrices)<a href="#pricing">Pris</a>@endif
                <a href="{{ route('help') }}">Hjelp</a>
                <a class="btn" href="{{ route('login') }}">Logg inn</a>
            </nav>
        </header>

        <main id="content" style="display: contents">
            <section class="hero">
                <div>
                    <h1>Se hvor mange kunder nettsiden <span class="marker">faktisk</span> gir deg.</h1>
                    <p class="lead">{{ config('app.name') }} teller hvor mange som trykket på telefonnummeret, trykket på e-posten eller sendte et skjema, og hvor de kom fra. Hver mandag får du svaret på vanlig norsk.</p>
                    <div class="controls"><a class="btn" href="{{ $start }}">{{ $startText }}</a><a class="btn plain" href="#dashboard">Se dashbordet</a></div>
                    <p class="muted" style="font-size: 14px">Lagret i Norge, på servere fra et finsk selskap. Ingen informasjonskapsler.</p>
                </div>
                <div class="card sample">
                    <span class="small muted">Mandagsmailen, med oppdiktede tall</span>
                    <p class="display">God mandag! Nettsiden ga <span class="marker">7 kundevink</span> forrige uke.</p>
                    <div class="thirds"><div><b>4</b>trykket på telefonnummer</div><div><b>2</b>sendte skjema</div><div><b>1</b>trykket på e-post</div></div>
                    <div class="tip" style="padding: 14px 16px; border-radius: 10px"><p style="font-size: 14px"><strong>Ukas vink:</strong> Siden «Bytte varmtvannsbereder» får besøk, men gir ingen kundevink. Prøv å vise telefonnummeret ved siden av overskriften.</p></div>
                </div>
            </section>

            <section id="dashboard">
                <h2>All statistikken, med kundene tegnet inn.</h2>
                <p class="muted">Besøkende, sider, kilder og enheter slik du kjenner det fra andre verktøy. Forskjellen er at hvert kundevink vises som en prikk i grafen og som en egen kolonne overalt.</p>
                <img class="shot" src="/images/dashboard.png" width="2560" height="1680" loading="lazy" alt="Dashbordet i {{ config('app.name') }} med nøkkeltall, en kurve over besøkende der hvert kundevink er en prikk, og tabeller over sider og henvisere.">
                <p class="small muted" style="font-size: 14px">Eksempel med oppdiktede tall. Mørkt utseende kan slås på av dem som vil.</p>
            </section>

            <section id="how">
                <h2>Besøkstall sier hvor mange som var innom. Kundevink sier hva det ga deg.</h2>
                <div class="columns">
                    <div class="card"><h3>1. Legg inn én linje</h3><p class="muted">Lim inn en kodelinje på nettsiden, eller la byrået ditt gjøre det.</p></div>
                    <div class="card"><h3>2. Vi teller henvendelsene</h3><p class="muted">Trykk på telefonnummer og e-post og sendte skjemaer telles automatisk. Du kan merke hvilken som helst knapp eller lenke selv.</p></div>
                    <div class="card"><h3>3. Les mandagsmailen</h3><p class="muted">Én kort e-post i uka: hvor mange kundevink du fikk, hvor de kom fra, og ett vink om hva du kan gjøre bedre.</p></div>
                </div>
            </section>

            <section class="columns">
                <div class="card deep">
                    <h2>Ingen informasjonskapsler. Ingen lagrede IP-adresser.</h2>
                    <p>Vi lagrer ikke hvem de besøkende er, bare hva som skjedde. Alt ligger i Norge, på servere fra et finsk selskap. <a href="{{ route('privacy') }}" style="color: inherit">Les hvordan det virker</a></p>
                </div>
                <div class="card" id="agencies">
                    <h2>For webbyråer: la rapporten gå ut i deres navn.</h2>
                    <p class="muted">Samle kundenes nettsteder på én konto, og vis hver kunde hvor mange henvendelser nettsiden dere laget gir. Med tillegget whitelabel ser kundene navnet og logoen deres i stedet for vår. Vi tar ikke kontakt med kundene deres for å selge direkte.</p>
                </div>
            </section>

            @if ($showPrices)
            <section id="pricing">
                <h2>Pris</h2>
                <div class="columns" style="max-width: 760px">
                    <div class="card"><h3>Per nettsted</h3><p class="price">{{ num($prices['site']) }} kr <small>per måned</small></p><p class="muted">Full statistikk, mandagsmail og så mange kolleger du vil.</p><a class="btn" href="{{ $start }}">{{ $startText }}</a></div>
                    <div class="card"><h3>Whitelabel</h3><p class="price">{{ num($prices['white_label']) }} kr <small>per måned</small></p><p class="muted">Et tillegg for hele kontoen: deres eget navn, logo og svaradresse.</p><a class="btn outline" href="{{ $contact ? 'mailto:'.$contact : $start }}">{{ $contact ? 'Ta kontakt' : $startText }}</a></div>
                </div>
            </section>
            @endif

            @unless ($open)
            <section id="waiting-list">
                <div class="card join">
                    <div>
                        <h2>Vil du ha {{ config('app.name') }} på nettsiden din?</h2>
                        <p class="muted">Vi har ikke åpnet for alle ennå. Sett deg på ventelisten, så skriver vi til deg når du kan få en konto. Det koster ingenting og binder deg ikke til noe.</p>
                        <p class="muted">Listen er for deg som har egen nettside, og for webbyråer som lager nettsider for andre.</p>
                    </div>
                    {{-- Counted by the server when it succeeds, so the script must not count it too. --}}
                    <form class="stack" method="post" action="{{ route('waiting-list') }}#waiting-list" data-site-ignore>
                        <x-counted />
                        <x-field name="email" type="email" label="E-post" :value="$typed['email'] ?? null" required maxlength="255" autocomplete="email" />
                        <x-field name="website" label="Nettside (valgfritt)" :value="$typed['website'] ?? null" maxlength="255" inputmode="url" autocapitalize="none" spellcheck="false" autocomplete="url" />
                        <div class="trap" aria-hidden="true"><label>La dette feltet stå tomt <input name="subject" tabindex="-1" autocomplete="off"></label></div>
                        <button class="btn">Sett meg på ventelisten</button>
                        <p class="small muted">Vi bruker adressen bare til å skrive til deg om {{ config('app.name') }}. <a href="{{ route('privacy') }}#waiting-list">Slik behandler vi den</a></p>
                    </form>
                </div>
            </section>
            @endunless
        </main>
    </div>
    <x-site-footer />
</x-base>
