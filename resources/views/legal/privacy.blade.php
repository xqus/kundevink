{{-- The text only. The help section puts its frame around it. Every heading needs an English id. --}}
<p>Denne siden forklarer hva sporingen på nettsider med {{ config('app.name') }} gjør, teknisk sett.</p>
<h2 id="what-we-read">Dette leser vi</h2>
<ul>
    <li>hvilken side som ble åpnet, tittelen på den og hvilket nettsted besøket kom fra</li>
    <li>kampanjemerking i adressen (utm). Resten av det som står etter spørsmålstegnet, sendes ikke til oss</li>
    <li>nettleser, system, type enhet og språk, uten versjoner</li>
    <li>omtrentlig by og land, slått opp på vår egen server</li>
    <li>trykk på telefonnummer, e-post og merkede knapper, og at et skjema ble sendt. Vi ser også hvilken del av siden det skjedde i, for eksempel menyen eller bunnen, og teksten på knappen som sendte skjemaet</li>
    <li>opplysninger eieren av nettsiden selv legger ved, for eksempel hva slags side det er. Verdier med e-postadresse eller telefonnummer lagres ikke</li>
    <li>hvor lenge siden var synlig</li>
</ul>
<h2 id="what-we-do-not-store">Dette lagrer vi ikke</h2>
<ul>
    <li>IP-adressen. Den brukes i det øyeblikket treffet kommer inn, og blir ikke lagret</li>
    <li>det som skrives i skjemaer. Koden leser det aldri</li>
    <li>informasjonskapsler eller annet i nettleseren til den besøkende</li>
</ul>
<h2 id="counting-visitors">Hvordan vi teller besøkende</h2>
<p>For å skille besøkende fra hverandre lager vi en kode av nettstedet, IP-adressen, nettleseren og et tilfeldig tall. Tallet byttes hver natt, og det gamle slettes. Derfor kan ikke en besøkende følges fra dag til dag eller fra ett nettsted til et annet. <a href="{{ route('help.article', ['counting-visits', 'visitor-code']) }}">Slik virker det teknisk</a></p>
<h2 id="how-long">Hvor lenge</h2>
<p>Enkeltbesøk slettes etter {{ config('product.retention_days') }} dager. Etter det er bare summer per dag igjen. Vi har sikkerhetskopier i 30 dager, så det som slettes, også det tilfeldige tallet, kan ligge der så lenge.</p>
<h2 id="errors">Når noe går galt</h2>
<p>{{ config('app.name') }} har en feillogg på serveren. Feiler et treff, kan loggen få med tidspunktet og tekniske opplysninger om treffet, men ikke IP-adressen til den besøkende. Vi bruker loggen bare til å finne og rette feil. Webserveren fører ingen egen logg.</p>
<p>Sentry varsler oss når noe går galt, og måler hvor lang tid noen av sidene våre tar. Feilmeldingene lagres i EU i opptil 90 dager. Før de sendes, fjerner vi IP-adressen, nettleseren, adressen til siden som ble besøkt, e-postadresser og hvem som var logget inn. Sentry er ikke med i sporingskoden eller i nettleseren din. Selskapet er amerikansk, og kan nå opplysningene fra USA. De oppgir at de er sertifisert under EU-U.S. Data Privacy Framework.</p>
<h2 id="google">Søkeord fra Google Search Console</h2>
<p>Eieren av et nettsted kan koble til Google Search Console. Det er frivillig, og gjelder bare eierens egen Google-konto, ikke de besøkende.</p>
<ul>
    <li><strong>Dette henter vi:</strong> listen over nettsteder kontoen har i Search Console, og søkeord, klikk, visninger og plassering per dag for nettstedet som velges. Vi har bare lov til å lese.</li>
    <li><strong>Dette lagrer vi:</strong> søkeordene med tallene, e-postadressen til Google-kontoen og en kryptert nøkkel til tilgangen.</li>
    <li><strong>Dette bruker vi det til:</strong> å vise søkeordene på dashbordet til nettstedet, for eieren og dem eieren deler dashbordet med. Vi bruker det ikke til noe annet, og selger eller gir det ikke videre.</li>
    <li><strong>Sletting:</strong> når eieren kobler fra Google eller sletter nettstedet, slettes både søkeordene og nøkkelen.</li>
</ul>
<p>Vi sender ingenting om de besøkende til Google. Bruken vår av opplysninger fra Googles API-er følger <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener">Google API Services User Data Policy</a>, også kravene om begrenset bruk (Limited Use).</p>
<h2 id="our-own-pages">På våre egne sider</h2>
<p>Vi bruker {{ config('app.name') }} på våre egne åpne sider også, på samme måte. Når noen logger inn, oppretter konto eller setter seg på ventelisten, teller vi at det skjedde, men ikke hvem det var. Sidene bak innloggingen teller vi ikke. Innloggingen bruker en informasjonskapsel for å huske at du er logget inn.</p>
<h2 id="waiting-list">Når du står på ventelisten</h2>
<p>For opplysningene på ventelisten er vi selv behandlingsansvarlig.</p>
<ul>
    <li><strong>Dette lagrer vi:</strong> e-postadressen din, nettsiden hvis du skriver den inn, og når du satte deg på listen. Vi får også en e-post med adressen og nettsiden når du melder deg på.</li>
    <li><strong>Hvorfor:</strong> for å skrive til deg om {{ config('app.name') }} og når du kan få en konto, slik du har bedt om. Vi bruker det ikke til noe annet, og gir det ikke videre for markedsføring.</li>
    <li><strong>Hvem som får dem:</strong> de samme leverandørene som for dem som har konto, også Mailgun, som sender e-posten. Se under.</li>
    <li><strong>Hvor lenge:</strong> til du får en konto, eller til du ber oss slette deg, og i sikkerhetskopiene i 30 dager til.</li>
    <li><strong>Vil du av listen?</strong> @if ($email = config('product.contact_email'))Skriv til <a href="mailto:{{ $email }}">{{ $email }}</a> fra adressen du meldte på, så sletter vi den, også i e-posten vi fikk. @endif Du har også de andre rettighetene som står under.</li>
</ul>
<h2 id="customers">Når du har konto hos oss</h2>
<p>For opplysninger om dem som har konto eller får tilgang, er vi selv behandlingsansvarlig. Om de besøkende på kundenes nettsider er vi databehandler. @if (config('product.provider.name'))Det står mer i <a href="{{ route('dpa') }}">databehandleravtalen</a>. @endif</p>
<ul>
    <li><strong>Dette lagrer vi:</strong> navn, e-postadresse, bedrift, passordet som en enveiskode, og valgene du gjør på kontoen. Betaler du for kontoen, lagrer vi også det som skal stå på fakturaen, som organisasjonsnummer, adresse, e-post og referanse, og om den er betalt. Når du logger inn eller åpner en delt lenke, lagrer vi også IP-adressen og nettleseren så lenge økten varer.</li>
    <li><strong>Hvorfor:</strong> for å levere tjenesten vi har avtalt med deg, for å fakturere den, og for å holde kontoen trygg.</li>
    <li><strong>Hvem som får dem:</strong> UpCloud, som drifter serveren i Norge, Laravel Forge, som vi styrer serveren med, og Mailgun, som sender e-posten fra EU. Sentry får feilmeldinger, men ikke hvem du er, se <a href="#errors">Når noe går galt</a>. Laravel, Mailgun og Sentry er amerikanske, og kan nå opplysningene fra USA. De oppgir at de er sertifisert under EU-U.S. Data Privacy Framework.</li>
    <li><strong>Hvor lenge:</strong> til kontoen slettes, og i sikkerhetskopiene i 30 dager til. Er du bare invitert til å se nettsteder, slettes innloggingen når du ikke lenger har tilgang til noen. Navnet og e-postadressen i en invitasjon ingen svarer på, slettes etter 30 dager.</li>
    <li><strong>Rettighetene dine:</strong> du kan be om innsyn, retting og sletting, og protestere mot bruken. Du kan også klage til <a href="https://www.datatilsynet.no" rel="noopener">Datatilsynet</a>.</li>
</ul>
@if ($email = config('product.contact_email'))
    <h2 id="contact">Kontakt</h2>
    <p>Har du spørsmål om personvern, skriv til @if (config('product.provider.name')){{ config('product.provider.name') }}, org.nr. {{ config('product.provider.number') }}, på @endif <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
@endif
