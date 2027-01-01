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
            <h2>På våre egne sider</h2>
            <p>Vi bruker {{ config('app.name') }} på våre egne åpne sider også, på samme måte. Når noen logger inn eller oppretter konto, teller vi at det skjedde, men ikke hvem det var. Sidene bak innloggingen teller vi ikke. Innloggingen bruker en informasjonskapsel for å huske at du er logget inn.</p>
        </main>
    </div>
</x-base>
