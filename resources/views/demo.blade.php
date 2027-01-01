@php($link = fn (?string $page = null) => route('demo', array_filter(['page' => $page, 'nettsted' => $id])))
<x-base :title="$thanks ? 'Takk for bestillingen | Demoside' : 'Demoside'">
    <div class="page demo">
        <section class="card" data-site-ignore>
            <h1>Demoside for sporingen</h1>
            @if ($id)
                <p>Sender til nettstedet med ID <strong>{{ $id }}</strong>. Trykk på noe under, og se i loggen nederst hva som blir sendt. <a href="{{ route('demo') }}">Bytt kode</a></p>
            @else
                <ol class="numbered">
                    <li><a href="{{ route('sites.create') }}">Legg til et nettsted</a> med adressen <strong>{{ request()->getHost() }}</strong>. Da holdes testen unna de ekte tallene dine.</li>
                    <li>Lim inn sporingskoden du får, eller bare ID-en.</li>
                </ol>
                <form class="row narrow" method="get" action="{{ route('demo') }}">
                    <div class="field"><label for="nettsted">Sporingskode eller ID</label><input id="nettsted" name="nettsted" required autocomplete="off" autocapitalize="none" spellcheck="false" @if ($invalid) aria-invalid="true" aria-describedby="feil" @endif>
                        @if ($invalid)<p class="error" id="feil">Fant ingen ID. Kopier kodelinjen fra Innstillinger på nytt.</p>@endif</div>
                    <div><button class="btn">Start testen</button></div>
                </form>
            @endif
            @if ($id)
                <ol class="log" id="logg" aria-live="polite" aria-label="Logg"><li class="muted" data-empty>Ingenting er sendt ennå.</li></ol>
                <p class="muted small">Tallene er på dashbordet etter omtrent et halvt minutt. Samme handling telles én gang per besøk, selv om du trykker flere ganger. Ingenting på siden ringer eller sender e-post.</p>
            @endif
        </section>

        <header class="card part">
            <code>&lt;header&gt;</code>
            <p><a href="tel:+4700000000">Ring 00 00 00 00</a></p>
            <nav class="part">
                <code>&lt;nav&gt;</code>
                <p><a href="{{ $link() }}">Forsiden</a> · <a href="{{ $link('takk') }}">Takkeside</a> · <a href="#kontakt" data-site-event="Trykket på Kontakt i menyen" data-site-lead>Kontakt</a></p>
            </nav>
        </header>

        <main class="card part" id="innhold">
            <code>&lt;main&gt;</code>
            @if ($thanks)
                <h2 data-site-event-view="Fullførte bestilling" data-site-lead>Takk for bestillingen</h2>
                <p>Denne siden teller «Fullførte bestilling» når den vises.</p>
            @else
                <h2>Telles som kundevink</h2>
                <div class="controls">
                    <a class="btn outline" href="tel:+4700000000">Telefonnummer</a>
                    <a class="btn outline" href="mailto:post@eksempel.example">E-postadresse</a>
                    <a class="btn outline" href="#befaring" data-site-event="Bestilte befaring" data-site-lead>Merket lenke</a>
                    <button class="btn outline" type="button" data-site-event="Åpnet chat" data-site-lead>Merket knapp</button>
                    <button class="btn outline" type="button" data-site-event="Valgte abonnement" data-site-lead data-site-meta-abonnement="Stor">Knapp med meta</button>
                    <button class="btn outline" type="button" id="fra-js">Fra JavaScript</button>
                </div>
                <form class="row narrow" id="kontakt">
                    <div class="field"><label for="melding">Kontaktskjema</label><input id="melding" name="melding" placeholder="Innholdet sendes aldri til oss"></div>
                    <div><button class="btn">Send skjema</button></div>
                </form>
                <form class="controls" data-site-event="Ba om pristilbud" data-site-lead><button class="btn outline">Send skjema med eget navn</button></form>

                <h2>Telles som annen hendelse</h2>
                <div class="controls"><a class="btn outline" href="#prisliste" data-site-event="Lastet ned prisliste">Last ned prisliste</a></div>

                <h2>Skal ikke telles</h2>
                <div class="controls">
                    <a class="btn outline" href="tel:+4700000001" data-site-ignore>Ignorert telefonnummer</a>
                    <a class="btn outline" href="#vanlig">Vanlig lenke</a>
                </div>
                <form class="row narrow" role="search">
                    <div class="field"><label for="s">Søk</label><input type="search" id="s" name="s"></div>
                    <div><button class="btn outline">Søk</button></div>
                </form>
            @endif
        </main>

        <aside class="card part">
            <code>&lt;aside&gt;</code>
            <p><a href="#tilbud" data-site-event="Trykket på tilbud i sidefeltet" data-site-lead>Se tilbudet</a></p>
        </aside>

        <footer class="card part">
            <code>&lt;footer&gt;</code>
            <p><a href="mailto:post@eksempel.example">post@eksempel.example</a> · <a href="tel:+4700000000">00 00 00 00</a></p>
        </footer>

        <div class="card part">
            <code>&lt;div&gt;</code>
            <p><a href="#utenfor" data-site-event="Trykket på lenke utenfor alt" data-site-lead>Lenke utenfor topp, meny, hovedinnhold og bunn</a></p>
        </div>
    </div>

    <script>
        (() => {
            const actions = @json(['phone' => App\Support\Format::action('telefon'), 'email' => App\Support\Format::action('epost'), 'form' => App\Support\Format::action('skjema')]);
            const answers = { 204: 'mottatt', 404: 'ukjent ID', 422: 'avvist. Nettstedet må ha adressen ' + location.hostname, 429: 'for mange treff' };
            const log = document.getElementById('logg');
            const original = window.fetch;
            // Show what the tracking script sends. It runs unchanged.
            window.fetch = (address, options) => {
                const answer = original(address, options);
                if (log && String(address).endsWith('/h')) {
                    const hit = JSON.parse(options.body);
                    const kind = { view: 'Sidevisning', time: `Tid på siden: ${hit.seconds} s`, event: hit.lead ? 'Kundevink: ' : 'Annen hendelse: ' }[hit.type];
                    const what = kind + (hit.name ? actions[hit.name] ?? hit.name : '');
                    const meta = Object.entries(hit.meta ?? {}).map(([key, value]) => ` · ${key}: ${value || 'utenfor'}`).join('');
                    const line = document.createElement('li');
                    const status = document.createElement('span');
                    status.className = 'muted';
                    status.textContent = ' · sendes';
                    line.append(what + meta, status);
                    log.querySelector('[data-empty]')?.remove();
                    log.prepend(line);
                    answer.then(({ status: code }) => (status.textContent = ` · ${answers[code] ?? 'feil ' + code}`), () => (status.textContent = ' · kom ikke fram'));
                }
                return answer;
            };
            // Nothing here should call, write or leave the page.
            document.addEventListener('click', (event) => event.target.closest?.('a[href^="tel:"], a[href^="mailto:"], .part a[href^="#"]') && event.preventDefault());
            document.addEventListener('submit', (event) => event.target.closest('.part') && event.preventDefault());
            document.getElementById('fra-js')?.addEventListener('click', () => window.siteEvent?.('Booket time', { lead: true, meta: { avdeling: 'Bergen' } }));
        })();
    </script>
    @if ($id)<script defer src="{{ url('/k.js') }}" data-site="{{ $id }}" data-site-meta-sidetype="demo"></script>@endif
</x-base>
