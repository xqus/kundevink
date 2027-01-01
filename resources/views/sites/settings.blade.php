<x-app title="Innstillinger" :site="$site">
    <div class="head"><h1>Innstillinger</h1></div>

    <section class="card">
        <h2>Sporingskode</h2>
        @if ($site->first_hit_at)
            <p><span class="status">Sporingen virker. Første besøk kom {{ $site->first_hit_at->timezone($site->timezone)->locale('nb')->isoFormat('D. MMMM YYYY') }}.</span></p>
        @else
            <p><span class="status waiting">Vi har ikke sett noen besøk ennå. Åpne nettsiden etter at koden er lagt inn, og last inn denne siden på nytt.</span></p>
        @endif
        <p>Lim inn linjen i &lt;head&gt; på alle sidene. I WordPress gjør du det i temaet, eller med et tillegg for kode i toppfeltet.</p>
        <x-code :code="$site->snippet()" />
        @if ($site->ownsHost(request()->getHost()))<p><a href="{{ route('demo', ['nettsted' => $site->public_id]) }}">Prøv koden på demosiden</a></p>@endif
        <p class="muted small">Koden setter ingen informasjonskapsler, lagrer ikke IP-adresser og leser aldri det folk skriver i skjemaer. Nevn statistikken i personvernerklæringen på nettsiden.</p>
    </section>

    <section class="card" id="tell">
        <h2>Hva som telles som kundevink</h2>
        <p>Dette telles uten at du gjør noe: trykk på lenker til telefonnummer og e-post, og skjemaer som sendes. Søk, innlogging, handlekurv og kommentarfelt telles ikke.</p>
        <p>Alt annet kan du merke selv. Velg navnet fritt, det er det som vises i statistikken. Med <code>data-site-lead</code> telles det som kundevink, uten havner det under «Andre hendelser».</p>
        <div class="steps">
            <div><h3>En lenke eller knapp</h3><x-code code='<a href="/befaring" data-site-event="Bestilte befaring" data-site-lead>Bestill befaring</a>' /></div>
            <div><h3>Et skjema med eget navn</h3><x-code code='<form data-site-event="Ba om pristilbud" data-site-lead>' /></div>
            <div><h3>En takkeside, som teller når den vises</h3><x-code code='<div data-site-event-view="Fullførte bestilling" data-site-lead></div>' /></div>
            <div><h3>Fra JavaScript, for eksempel i en bookingløsning eller chat</h3><x-code code="window.siteEvent && siteEvent('Booket time', { lead: true });" /></div>
            <div><h3>Noe du vil telle, men som ikke er en henvendelse</h3><x-code code='<a href="/prisliste.pdf" data-site-event="Lastet ned prisliste">Prisliste</a>' /></div>
            <div><h3>Noe som ikke skal telles</h3><x-code code='<a href="tel:22334455" data-site-ignore>Vakttelefon for ansatte</a>' /></div>
            <div><h3>Bare noen av sidene, når resten krever innlogging</h3><p>Legg til dette i kodelinjen. En stjerne betyr «alt som begynner med». Ingenting sendes fra de andre sidene.</p><x-code code='data-pages="/ /priser /hjelp*"' /></div>
        </div>
        <h3 id="meta">Meta: send med egne opplysninger</h3>
        <p>Legg til korte opplysninger på alt som telles, for eksempel hvilken tjeneste eller avdeling det gjelder. Dashbordet viser antall for hver verdi. Hvor på siden det skjedde og teksten på skjemaknappen kommer med av seg selv.</p>
        <div class="steps">
            <div><h3>På en lenke, en knapp eller et skjema</h3><x-code code='<a href="tel:22334455" data-site-meta-avdeling="Bergen">' /></div>
            <div><h3>På en del av siden. Gjelder alt inni</h3><x-code code='<section data-site-meta-tjeneste="Bad">' /></div>
            <div><h3>På hele siden, også sidevisningen</h3><x-code code='<body data-site-meta-sidetype="produkt">' /></div>
            <div><h3>Fra JavaScript</h3><x-code code="window.siteEvent && siteEvent('Booket time', { lead: true, meta: { avdeling: 'Bergen' } });" /></div>
        </div>
        <p class="muted small">Opptil ti opplysninger om gangen, med navn på høyst 40 tegn og verdier på høyst 100. Ikke send navn eller annet som peker på en person. Verdier med e-postadresse eller sju sifre eller flere på rad blir ikke lagret.</p>

        <p class="muted small">Skjemaer i en ramme fra et annet nettsted, som HubSpot eller Google Forms, kan vi ikke se. Bruk en takkeside til dem.</p>

        <h3>Registrert så langt</h3>
        @if ($actions->isEmpty())
            <p class="muted">Ingen handlinger ennå. De dukker opp her etter første gang, og da kan du velge om de skal telle som kundevink.</p>
        @else
            <p class="muted small">Endringer gjelder også de siste {{ config('kundevink.retention_days') }} dagene. Eldre tall blir stående.</p>
            <table class="list cards-on-phone">
                <thead><tr><th scope="col">Handling</th><th scope="col" class="num">Siste {{ config('kundevink.retention_days') }} dager</th><th scope="col">Teller som</th></tr></thead>
                <tbody>
                    @foreach ($actions as $action)
                        <tr>
                            <th scope="row">{{ App\Support\Format::action($action->name) }}</th>
                            <td class="num" data-label="Antall">{{ tall($action->total) }}</td>
                            <td><form method="post" action="{{ route('settings.action', $site) }}">
                                @csrf @method('patch')
                                <input type="hidden" name="name" value="{{ $action->name }}">
                                <div class="field"><select name="is_kundevink" aria-label="{{ App\Support\Format::action($action->name) }} teller som" data-submit-on-change style="min-width: 170px">
                                    <option value="1" @selected($action->is_kundevink)>Kundevink</option>
                                    <option value="0" @selected(! $action->is_kundevink)>Annen hendelse</option>
                                </select></div>
                            </form></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @php($agency = $site->account->isAgency())
    <section class="card" id="del">
        <h2>Del statistikken</h2>

        <h3>Med en lenke</h3>
        @if ($site->share_token)
            <p>Alle som har lenken, ser dashbordet for {{ $site->host }} uten å logge inn. De kan ikke endre noe.</p>
            <x-code :code="route('shared', $site->share_token)" />
            <form method="post" action="{{ route('settings.unshare', $site) }}">@csrf @method('delete')<button class="btn outline">Slå av lenken</button></form>
        @else
            <p>Den som får lenken, ser dashbordet uten å logge inn. Du kan slå den av når du vil.</p>
            <form method="post" action="{{ route('settings.share', $site) }}">@csrf<button class="btn outline">Lag en lenke</button></form>
        @endif

        <h3 id="kunder">{{ $agency ? 'Kunder med egen innlogging' : 'Med egen innlogging' }}</h3>
        <p>{{ $agency ? "Kunden ser dashbordet, kundevink og økter for {$site->host}, med logoen deres øverst. De kan ikke endre noe eller se de andre kundene deres." : "Den du inviterer, ser dashbordet, kundevink og økter for {$site->host}, men ikke de andre nettstedene dine. De kan ikke endre noe." }}</p>
        @if ($clients->isNotEmpty())
            <table class="list cards-on-phone"><thead><tr><th scope="col">Navn</th><th scope="col">E-post</th><th></th></tr></thead><tbody>
                @foreach ($clients as $client)
                    <tr><th scope="row">{{ $client->name }}</th><td>{{ $client->email }}</td>
                        <td class="num"><form method="post" action="{{ route('settings.clients.destroy', [$site, $client]) }}">@csrf @method('delete')<button class="btn plain" aria-label="Fjern tilgangen til {{ $client->name }}">Fjern tilgang</button></form></td></tr>
                @endforeach
            </tbody></table>
        @endif
        <form class="stack narrow" method="post" action="{{ route('settings.clients.store', $site) }}">
            @csrf
            <div class="row"><x-field name="name" id="client-name" label="Navn" :value="''" required /><x-field name="email" id="client-email" type="email" label="E-post" required /></div>
            <label class="check"><input type="checkbox" name="report" value="1" @checked($agency)><span>Send også mandagsmailen til {{ $agency ? 'kunden' : 'denne personen' }}</span></label>
            <div><button class="btn">{{ $agency ? 'Inviter kunden' : 'Inviter' }}</button></div>
        </form>
    </section>

    <form class="card" id="offentlig" method="post" action="{{ route('settings.publish', $site) }}">
        @csrf @method('put')
        <h2>Offentlig statistikk</h2>
        <p>En egen side som hvem som helst kan åpne, med bare det du krysser av her. Enkeltbesøk vises aldri.</p>
        <label class="check"><input type="checkbox" name="is_public" value="1" @checked($site->is_public)><span><strong>Vis en offentlig side for {{ $site->host }}</strong></span></label>
        @if ($site->is_public)<x-code :code="route('public', $site->public_id)" /><p><a href="{{ route('public', $site->public_id) }}">Åpne siden</a></p>@endif
        <fieldset class="stack">
            <legend>Dette vises</legend>
            <label class="check"><input type="checkbox" checked disabled><span>Besøkende (alltid med)</span></label>
            @foreach (App\Stats\PublicParts::ALL as $part => [$label])
                <label class="check"><input type="checkbox" name="parts[]" value="{{ $part }}" @checked(in_array($part, $publicParts, true))><span>{{ $label }}</span></label>
            @endforeach
        </fieldset>
        <p class="muted small">Sider og henvisere kan røpe adresser du ikke har lenket til. Rader med færre enn {{ App\Stats\PublicParts::MIN_VISITORS }} besøkende blir ikke med.</p>
        <div><button class="btn">Lagre</button></div>
    </form>

    <form class="card" method="post" action="{{ route('settings.update', $site) }}">
        @csrf @method('patch')
        <h2>Nettstedet</h2>
        <div class="row narrow"><x-field name="name" label="Navn" :value="$site->name" required /><x-field name="domain" label="Nettadresse" :value="$site->host" required /></div>
        <div class="row narrow"><x-timezone-field :value="$site->timezone">Bestemmer når en dag begynner, og når mandagsmailen kommer. Besøk som alt er telt, blir stående på den dagen og timen de har.</x-timezone-field></div>
        <div><button class="btn">Lagre endringer</button></div>
    </form>

    <details class="card" @if ($errors->has('confirm')) open @endif>
        <summary><strong>Slett nettstedet</strong></summary>
        <form class="stack narrow" method="post" action="{{ route('settings.destroy', $site) }}" style="padding-top: 12px">
            @csrf @method('delete')
            <p>Alle tall, mottakere og tilganger for {{ $site->host }} slettes for godt. Dette kan ikke angres.</p>
            <x-field name="confirm" label="Skriv {{ $site->host }} for å bekrefte" required autocomplete="off" />
            <div><button class="btn danger">Slett nettstedet og alle tallene</button></div>
        </form>
    </details>
</x-app>
