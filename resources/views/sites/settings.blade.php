<x-app title="Innstillinger" :site="$site">
    <div class="head"><h1>Innstillinger</h1></div>

    <section class="card">
        <h2>Sporingskode</h2>
        @if ($site->first_hit_at)
            <p><span class="status">Sporingen virker. Første besøk kom {{ $site->first_hit_at->timezone($site->timezone)->locale('nb')->isoFormat('D. MMMM YYYY') }}.</span></p>
        @else
            <p><span class="status waiting">Vi har ikke sett noen besøk ennå. Åpne nettsiden etter at koden er lagt inn, og last inn denne siden på nytt.</span></p>
        @endif
        <p>Lim inn linjen i &lt;head&gt; på alle sidene.</p>
        <x-code :code="$site->snippet()" />
        <ul class="links">
            <li><a href="{{ route('help.article', ['getting-started', 'site-builders']) }}">Slik gjør du det i WordPress, Wix, Squarespace og andre</a></li>
            @unless ($site->first_hit_at)<li><a href="{{ route('help.article', ['troubleshooting', 'no-visits']) }}">Kommer det ingen besøk?</a></li>@endunless
            <li><a href="{{ route('help.article', ['troubleshooting', 'logins-and-apps']) }}">Tell bare noen av sidene</a></li>
            <li><a href="{{ route('help.article', ['privacy', 'privacy-policy']) }}">Nevn statistikken i personvernerklæringen</a></li>
        </ul>
    </section>

    <section class="card" id="actions">
        <h2>Hva som telles som kundevink</h2>
        <p>Trykk på telefonnummer og e-post, og skjemaer som sendes, telles av seg selv. Alt annet kan du merke selv.</p>
        <ul class="links">
            <li><a href="{{ route('help.article', ['events', 'counted-automatically']) }}">Dette telles av seg selv</a></li>
            <li><a href="{{ route('goals.create', $site) }}">Lag et mål, for eksempel når noen åpner takkesiden</a></li>
            <li><a href="{{ route('help.article', ['events', 'mark-your-own']) }}">Tell andre knapper, lenker, skjemaer og takkesider</a></li>
            <li><a href="{{ route('help.article', ['events', 'javascript']) }}">Tell fra JavaScript, for eksempel en booking eller chat</a></li>
            <li><a href="{{ route('help.article', ['events', 'meta']) }}">Send med egne opplysninger, som avdeling eller tjeneste</a></li>
            <li><a href="{{ route('help.article', ['troubleshooting', 'missing-leads']) }}">Mangler det et kundevink?</a></li>
        </ul>

        <h3>Telles av seg selv</h3>
        <p class="muted small">Her velger du selv. Endringer gjelder også de siste {{ config('product.retention_days') }} dagene. Eldre tall blir stående.</p>
        <table class="list cards-on-phone" id="automatic">
            <thead><tr><th scope="col">Handling</th><th scope="col" class="num">Siste {{ config('product.retention_days') }} dager</th><th scope="col">Teller som</th></tr></thead>
            <tbody>
                @foreach ($actions as $action)
                    <tr>
                        <th scope="row">{{ App\Support\Format::action($action->name) }}</th>
                        <td class="num" data-label="Antall">{{ num($action->total) }}</td>
                        <td><form method="post" action="{{ route('settings.action', $site) }}">
                            @csrf @method('patch')
                            <input type="hidden" name="name" value="{{ $action->name }}">
                            <div class="field"><select name="is_lead" aria-label="{{ App\Support\Format::action($action->name) }} teller som" data-submit-on-change style="min-width: 170px">
                                <option value="1" @selected($action->is_lead)>Kundevink</option>
                                <option value="0" @selected(! $action->is_lead)>Annen hendelse</option>
                            </select></div>
                        </form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>Merket i nettsiden</h3>
        @if ($marked->isEmpty())
            <p class="muted">Ingen ennå. Hendelser du merker selv, dukker opp her etter første gang.</p>
        @else
            <p class="muted small">Koden på nettsiden avgjør. Hendelser med <code>data-site-lead</code> er kundevink.</p>
            <table class="list cards-on-phone" id="marked">
                <thead><tr><th scope="col">Hendelse</th><th scope="col" class="num">Siste {{ config('product.retention_days') }} dager</th><th scope="col">Teller som</th></tr></thead>
                <tbody>
                    @foreach ($marked as $action)
                        <tr>
                            <th scope="row">{{ App\Support\Format::action($action->name) }}</th>
                            <td class="num" data-label="Antall">{{ num($action->total) }}</td>
                            <td data-label="Teller som">{{ $action->is_lead ? 'Kundevink' : 'Annen hendelse' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if ($google || $canConnectGoogle)
        <section class="card" id="google">
            <h2>Søkeord fra Google</h2>
            @if (! $google)
                <p>Se hva folk søkte etter da de fant {{ $site->host }} på Google. Tallene hentes fra Google Search Console, så nettstedet må være lagt til der først.</p>
                <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn outline">Koble til Google</button></form>
                <p class="muted small">Vi får bare lese, ikke endre noe. Ingenting om de besøkende sendes til Google.</p>
            @else
                @if ($google->lost_access_at)
                    <p><span class="status silent">Google slipper oss ikke inn lenger. Søkeordene vi har hentet, blir stående.</span></p>
                @elseif ($google->property)
                    <p><span class="status">Koblet til{{ $google->google_email ? ' med '.$google->google_email : '' }}. Henter tall for {{ App\Models\SearchConnection::propertyName($google->property) }}.</span></p>
                @else
                    <p><span class="status waiting">Koblet til{{ $google->google_email ? ' med '.$google->google_email : '' }}, men du må velge nettsted.</span></p>
                @endif
                <p>Søkeordene vises på dashbordet, også for dem du deler det med. De er aldri med på den offentlige siden.</p>
                <div class="controls">
                    @if ($canConnectGoogle)
                        @if ($google->lost_access_at)
                            <form method="post" action="{{ route('search.connect', $site) }}">@csrf<button class="btn">Koble til på nytt</button></form>
                        @else
                            <a class="btn outline" href="{{ route('search.choose', $site) }}">{{ $google->property ? 'Velg et annet nettsted' : 'Velg nettsted' }}</a>
                        @endif
                    @endif
                    <form method="post" action="{{ route('search.disconnect', $site) }}">@csrf @method('delete')<button class="btn outline">Koble fra og slett søkeordene</button></form>
                </div>
            @endif
            <ul class="links"><li><a href="{{ route('help.article', ['dashboard', 'search-terms']) }}">Slik virker søkeordene, og slik legger du nettstedet til hos Google</a></li></ul>
            @includeWhen($google && session('google_choice'), 'partials.google-choice', ['choice' => session('google_choice')])
        </section>
    @endif

    <section class="card" id="share">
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

        <h3 id="clients">Med egen innlogging</h3>
        <p>Den du inviterer, ser dashbordet, kundevink og økter for {{ $site->host }}, men ikke de andre nettstedene dine. De kan ikke endre noe.@if ($site->account->hasWhiteLabel()) Øverst står {{ $site->account->logo_path ? 'logoen til ' : '' }}{{ $site->account->name }}, ikke {{ config('app.name') }}.@endif</p>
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
            <label class="check"><input type="checkbox" name="report" value="1"><span>Send også mandagsmailen til denne personen</span></label>
            <div><button class="btn">Inviter</button></div>
        </form>
    </section>

    <form class="card" id="public" method="post" action="{{ route('settings.publish', $site) }}">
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
