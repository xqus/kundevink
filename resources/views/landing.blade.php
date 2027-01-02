@php
    $open = config('product.registration');
    $contact = config('product.contact_email');
    $start = $open ? route('register') : '#waiting-list';
    $startText = $open ? 'Kom i gang' : 'Sett meg på ventelisten';
    $prices = config('product.prices');
@endphp
<x-base :canonical="canonical(route('landing'))" :title="config('app.name').': enkel nettstatistikk med godt personvern'" :description="'Se hvor mange som besøker nettsiden, hvor de kommer fra, og hva de gjør der. '.config('app.name').' er enkel nettstatistikk på norsk, uten informasjonskapsler og med data lagret i Norge.'">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <a class="skip" href="#content">Hopp til innholdet</a>
    <div class="landing">
        <header class="top">
            <x-logo />
            <nav aria-label="Meny">
                <a href="#dashboard">Dashbordet</a>
                <a href="#how">Slik virker det</a>
                <a href="#agencies">For byråer</a>
                <a href="#pricing">Priser</a>
                <a href="{{ route('help') }}">Hjelp</a>
                <a class="btn" href="{{ auth()->check() ? route('home') : route('login') }}">{{ auth()->check() ? 'Åpne '.config('app.name') : 'Logg inn' }}</a>
            </nav>
        </header>

        <main id="content" style="display: contents">
            <section class="hero">
                <div>
                    <h1>Se hva som <span class="marker">faktisk</span> skjer på nettsiden din.</h1>
                    <p class="lead">{{ config('app.name') }} viser hvor mange som er innom, hvor de kommer fra, og hva de gjør der. Tallene er lette å forstå, og vi lagrer ikke hvem de besøkende er. Hver mandag får du en kort oppsummering på e-post.</p>
                    <div class="controls"><a class="btn" href="{{ $start }}">{{ $startText }}</a><a class="btn plain" href="#dashboard">Se dashbordet</a></div>
                    <div class="callout">
                        <p><strong>Vi tar vare på dem som besøker deg.</strong> Du skal få vite hvordan nettsiden gjør det, uten at noen blir overvåket. Derfor er {{ config('app.name') }} laget med GDPR og privatliv i tankene: ingen informasjonskapsler, ingen lagrede IP-adresser, og tallene ligger i Norge. <a href="{{ route('privacy') }}">Slik gjør vi det</a></p>
                    </div>
                </div>
                <div class="card sample">
                    <span class="small muted">En uke på nettsiden, med oppdiktede tall</span>
                    <p class="display"><span class="marker">412 besøkende</span> var innom forrige uke.</p>
                    <svg viewBox="0 0 400 96" aria-hidden="true">
                        <path class="area" d="M6 62 71 44 135 50 200 22 265 34 329 70 394 58V96H6Z" />
                        <path class="line" d="M6 62 71 44 135 50 200 22 265 34 329 70 394 58" />
                        <circle cx="71" cy="44" r="6" /><circle cx="200" cy="22" r="6" /><circle cx="265" cy="34" r="6" />
                    </svg>
                    <div class="thirds"><div><b>186</b>kom fra Google</div><div><b>94</b>leste prisene</div><div><b>3</b>kundevink</div></div>
                    <p class="muted" style="font-size: 14px">Et kundevink er når noen trykker på telefonnummeret eller e-posten, eller sender et skjema.</p>
                </div>
            </section>

            <section id="dashboard">
                <h2>All statistikken på ett sted.</h2>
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
                    <p>Vi lagrer ikke hvem de besøkende er, bare hva som skjedde. Alt ligger i Norge. <a href="{{ route('privacy') }}" style="color: inherit">Les hvordan det virker</a></p>
                </div>
                <div class="card" id="agencies">
                    <h2>For webbyråer: la rapporten gå ut i deres navn.</h2>
                    <p class="muted">Samle kundenes nettsteder på én konto, og vis hver kunde hvor mange henvendelser nettsiden dere laget gir. Med tillegget whitelabel ser kundene navnet og logoen deres i stedet for vår. Vi tar ikke kontakt med kundene deres for å selge direkte.</p>
                </div>
            </section>

            <section id="pricing">
                <h2>Liten nettside? Da er det <span class="marker">gratis</span>.</h2>
                <p class="muted">Alle får alt: hele dashbordet, mandagsmailen og så mange kolleger de vil. Prisen avhenger bare av størrelsen. De første 3 til 7 ukene er gratis, og så betaler du fra den 1. i en måned.</p>
                <div class="columns">
                    <div class="card"><h3>Ett lite nettsted</h3><p class="price">Gratis</p><p class="muted">For deg med ett nettsted og opptil {{ num($prices['free_visitors']) }} besøkende i måneden.</p></div>
                    <div class="card"><h3>Ett større nettsted</h3><p class="price">{{ num($prices['site']) }} kr <small>i måneden</small></p><p class="muted">Når nettstedet har flere enn {{ num($prices['free_visitors']) }} besøkende i måneden. Prisen er den samme uansett hvor mange flere det blir.</p></div>
                    <div class="card"><h3>Flere nettsteder</h3><p class="price">+ {{ num($prices['extra_site']) }} kr <small>i måneden</small></p><p class="muted">For hvert nettsted etter det første, som koster {{ num($prices['site']) }} kr. Ti nettsteder blir {{ num($prices['site'] + 9 * $prices['extra_site']) }} kr.</p></div>
                </div>
                <div class="callout">
                    <p><strong>Viser du tallene til egne kunder?</strong> Med whitelabel ser de navnet og logoen deres i stedet for vår. Det koster {{ num($prices['white_label']) }} kr i måneden for hele kontoen, uansett hvor mange kunder dere har.</p>
                </div>
                <div class="controls"><a class="btn" href="{{ $start }}">{{ $startText }}</a><a class="btn plain" href="{{ route('help.article', ['getting-started', 'pricing']) }}">Slik regner vi ut prisen</a></div>
            </section>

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
