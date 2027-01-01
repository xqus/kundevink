<x-base :title="'Slik behandler '.config('app.name').' besøksdata'">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <div class="landing" style="gap: 40px">
        <header class="top"><x-logo /></header>
        <main class="prose">
            <h1 style="font-size: 38px">Slik behandler vi besøksdata</h1>
            <p>Denne siden forklarer hva sporingen på nettsider med {{ config('app.name') }} gjør, teknisk sett.</p>
            <h2>Dette leser vi</h2>
            <ul>
                <li>hvilken side som ble åpnet, tittelen på den og hvilket nettsted besøket kom fra</li>
                <li>kampanjemerking i adressen (utm). Resten av det som står etter spørsmålstegnet, sendes ikke til oss</li>
                <li>nettleser, system, type enhet og språk, uten versjoner</li>
                <li>omtrentlig by og land, slått opp på vår egen server</li>
                <li>trykk på telefonnummer, e-post og merkede knapper, og at et skjema ble sendt. Vi ser også hvilken del av siden det skjedde i, for eksempel menyen eller bunnen, og teksten på knappen som sendte skjemaet</li>
                <li>opplysninger eieren av nettsiden selv legger ved, for eksempel hva slags side det er. Verdier med e-postadresse eller telefonnummer lagres ikke</li>
                <li>hvor lenge siden var synlig</li>
            </ul>
            <h2>Dette lagrer vi ikke</h2>
            <ul>
                <li>IP-adressen. Den brukes i det øyeblikket treffet kommer inn, og blir ikke lagret</li>
                <li>det som skrives i skjemaer. Koden leser det aldri</li>
                <li>informasjonskapsler eller annet i nettleseren til den besøkende</li>
            </ul>
            <h2>Hvordan vi teller besøkende</h2>
            <p>For å skille besøkende fra hverandre lager vi en kode av IP-adressen, nettleseren og et tilfeldig tall. Tallet byttes hver natt, og det gamle slettes. Derfor kan ikke en besøkende følges fra dag til dag eller fra ett nettsted til et annet.</p>
            <h2>Hvor lenge</h2>
            <p>Enkeltbesøk slettes etter {{ config('kundevink.retention_days') }} dager. Etter det er bare summer per dag igjen.</p>
            <h2 id="google">Søkeord fra Google Search Console</h2>
            <p>Eieren av et nettsted kan koble til Google Search Console. Det er frivillig, og gjelder bare eierens egen Google-konto, ikke de besøkende.</p>
            <ul>
                <li><strong>Dette henter vi:</strong> listen over nettsteder kontoen har i Search Console, og søkeord, klikk, visninger og plassering per dag for nettstedet som velges. Vi har bare lov til å lese.</li>
                <li><strong>Dette lagrer vi:</strong> søkeordene med tallene, e-postadressen til Google-kontoen og en kryptert nøkkel til tilgangen.</li>
                <li><strong>Dette bruker vi det til:</strong> å vise søkeordene på dashbordet til nettstedet, for eieren og dem eieren deler dashbordet med. Vi bruker det ikke til noe annet, og selger eller gir det ikke videre.</li>
                <li><strong>Sletting:</strong> når eieren kobler fra Google eller sletter nettstedet, slettes både søkeordene og nøkkelen.</li>
            </ul>
            <p>Vi sender ingenting om de besøkende til Google. Bruken vår av opplysninger fra Googles API-er følger <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">Google API Services User Data Policy</a>, også kravene om begrenset bruk (Limited Use).</p>
            <h2>På våre egne sider</h2>
            <p>Vi bruker {{ config('app.name') }} på våre egne åpne sider også, på samme måte. Når noen logger inn eller oppretter konto, teller vi at det skjedde, men ikke hvem det var. Sidene bak innloggingen teller vi ikke. Innloggingen bruker en informasjonskapsel for å huske at du er logget inn.</p>
            @if ($email = config('kundevink.contact_email'))
                <h2>Kontakt</h2>
                <p>Har du spørsmål om personvern, skriv til @if (config('kundevink.provider.name')){{ config('kundevink.provider.name') }}, org.nr. {{ config('kundevink.provider.number') }}, på @endif <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
            @endif
        </main>
    </div>
</x-base>
