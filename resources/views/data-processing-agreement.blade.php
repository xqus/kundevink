@php
    $provider = config('product.provider');
    $days = config('product.retention_days');
@endphp
<x-base :canonical="canonical(route('dpa'))" :title="'Databehandleravtale for '.config('app.name')">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <div class="landing" style="gap: 40px">
        <header class="top"><x-logo /></header>
        <main class="prose">
            <h1 style="font-size: clamp(30px, 8vw, 38px)">Databehandleravtale for {{ config('app.name') }}</h1>
            <p>Gjelder fra 1. januar 2027.</p>
            <h2>1. Hvem avtalen er mellom</h2>
            <p>Avtalen er mellom {{ $provider['name'] }}, org.nr. {{ $provider['number'] }} («vi»), og virksomheten som har kontoen i {{ config('app.name') }} («du»). Den er en del av <a href="{{ route('terms') }}">vilkårene</a>, og gjelder så lenge vi behandler personopplysninger for deg. Sier vilkårene og denne avtalen noe ulikt om personopplysninger, gjelder denne avtalen.</p>
            <p>Avtalen oppfyller kravet om databehandleravtale i artikkel 28 i personvernforordningen (GDPR). Ord som «personopplysninger» og «behandling» betyr det samme her som der.</p>
            <h2>2. Roller</h2>
            <ul>
                <li><strong>Har du kontoen for din egen nettside,</strong> er du behandlingsansvarlig, og vi er databehandler.</li>
                <li><strong>Er du et webbyrå med kundenes nettsider på kontoen,</strong> er kunden din vanligvis behandlingsansvarlig. Da er du databehandler for kunden, og vi er underdatabehandler for deg. Du må ha en databehandleravtale med kunden og lov til å bruke oss. Instrukser fra kunden går gjennom deg.</li>
            </ul>
            <p>For opplysninger om deg som kunde hos oss, som navn, e-post og innlogging på kontoen, er vi selv behandlingsansvarlig. De er ikke en del av denne avtalen, men står på siden om <a href="{{ route('privacy') }}#customers">personvern</a>.</p>
            <h2>3. Hva vi behandler</h2>
            <p>Vedlegg A beskriver formålet, hvem opplysningene gjelder, hva vi behandler og hvor lenge.</p>
            <h2>4. Vi følger instruksene dine</h2>
            <p>Vi behandler personopplysningene bare etter dokumenterte instrukser fra deg. Instruksene er denne avtalen, vilkårene og valgene du gjør i {{ config('app.name') }}. Andre instrukser gir du skriftlig på e-post.</p>
            <ul>
                <li>Vi bruker ikke opplysningene til egne formål, og selger dem ikke.</li>
                <li>Krever en lov at vi gjør noe annet, sier vi fra først, hvis loven tillater det.</li>
                <li>Mener vi at en instruks bryter personvernreglene, sier vi fra med en gang.</li>
            </ul>
            <h2>5. Dette har du ansvar for</h2>
            <ul>
                <li>Ha et rettslig grunnlag for statistikken, og vurder om du trenger samtykke fra de besøkende.</li>
                <li>Fortell de besøkende om statistikken, for eksempel i personvernerklæringen.</li>
                <li>Ikke send oss navn, e-postadresser, helseopplysninger eller andre personopplysninger i egne hendelser, meta, sidetitler eller adresser.</li>
                <li>Bestem hvem som får se tallene, også når du lager en lenke eller en offentlig side.</li>
            </ul>
            <p>Er du byrå, sørger du for at kunden gjør dette.</p>
            <h2>6. Taushetsplikt og sikkerhet</h2>
            <p>Bare de som trenger det for å levere tjenesten, får tilgang til opplysningene, og de har taushetsplikt. Taushetsplikten gjelder også etter at avtalen er slutt.</p>
            <p>Vi har tekniske og organisatoriske tiltak som passer til risikoen, slik artikkel 32 krever. De står i vedlegg C. Vi kan endre tiltakene, men ikke slik at sikkerheten samlet sett blir dårligere.</p>
            <h2>7. Underleverandører</h2>
            <p>Du godtar at vi bruker underleverandørene i vedlegg B. Vil vi ta i bruk en ny eller bytte ut en, får du beskjed på e-post minst 30 dager før.</p>
            <ul>
                <li>Er du uenig av saklige grunner, si fra innen fristen. Finner vi ingen løsning, kan du si opp før endringen gjelder, og få tilbake det du har betalt for tiden etter.</li>
                <li>Underleverandøren skal ha de samme pliktene om personvern som vi har etter denne avtalen.</li>
                <li>Vi har ansvar overfor deg for at underleverandørene gjør det de skal.</li>
            </ul>
            <p><strong>Overføring ut av EØS:</strong> Vi lagrer tallene i Norge. E-post sendes fra EU. Vi overfører ikke personopplysninger ut av EØS uten instruks fra deg og et gyldig overføringsgrunnlag etter kapittel V i GDPR. Du godtar overføringene som står i vedlegg B.</p>
            <h2>8. Vi hjelper deg</h2>
            <ul>
                <li><strong>Innsyn, sletting og andre rettigheter:</strong> Vi hjelper deg å svare. Tar en besøkende kontakt med oss, sender vi henvendelsen videre til deg. Vi lagrer ikke noe som forteller hvem en besøkende er, så som regel kan verken du eller vi finne fram til én person.</li>
                <li><strong>Brudd på personopplysningssikkerheten:</strong> Vi sier fra på e-post uten ugrunnet opphold, og om mulig innen 48 timer etter at vi oppdaget bruddet. Du får vite hva som har skjedd, hvem og hva det gjelder, hva følgene kan bli, og hva vi gjør. Vet vi ikke alt med en gang, sender vi resten etter hvert. Det er du som melder til Datatilsynet og de berørte når det kreves.</li>
                <li><strong>Vurderinger:</strong> Vi gir deg opplysningene du trenger for å vurdere sikkerhet og personvernkonsekvenser, og for å rådføre deg med Datatilsynet.</li>
            </ul>
            <h2>9. Når avtalen slutter</h2>
            <p>Du sletter et nettsted under Innstillinger. Da slettes besøkene, hendelsene og summene fra databasen med en gang. Vil du ha en kopi av dem, må du be om det før du sletter. Du får den i et vanlig filformat.</p>
            <p>Sier du opp uten å slette selv, sletter vi alt fra databasen senest 30 dager etter at avtalen er slutt. Du kan be oss bekrefte det skriftlig. Vi beholder bare det loven krever at vi tar vare på.</p>
            <p>Det som er slettet, kan ligge i sikkerhetskopiene hos UpCloud i opptil 30 dager til. Vi bruker kopiene bare til å gjenopprette tjenesten etter en feil. Må vi gjøre det, sletter vi på nytt det som var slettet.</p>
            <h2>10. Kontroll</h2>
            <p>Vi gir deg opplysningene du trenger for å se at vi følger avtalen og artikkel 28. Holder ikke det, kan du eller en uavhengig revisor med taushetsplikt kontrollere oss.</p>
            <ul>
                <li>Du varsler minst 30 dager før, og kan gjøre det én gang i året. Har det vært et brudd, eller krever en tilsynsmyndighet det, gjelder ikke disse grensene.</li>
                <li>Hver av oss dekker sine egne kostnader. Tar kontrollen mer enn én arbeidsdag hos oss, avtaler vi prisen for resten på forhånd.</li>
                <li>Kontrollen kan ikke gi innsyn i andre kunders opplysninger.</li>
            </ul>
            <h2>11. Ansvar</h2>
            <p>Ansvarsbegrensningen i vilkårene gjelder også mellom oss etter denne avtalen. Den begrenser ikke rettighetene de besøkende har etter GDPR, eller gebyrer en myndighet gir en av oss.</p>
            <h2>12. Endringer, lov og tvister</h2>
            <p>Endrer vi noe som har betydning for deg, får du beskjed på e-post minst 30 dager før. Norsk rett gjelder, og tvister løses slik det står i vilkårene.</p>
            <h2>13. Kontakt og signatur</h2>
            <p>Avtalen gjelder uten signatur når du har godtatt vilkårene. Trenger du et signert eksemplar, skriv til <a href="mailto:{{ config('product.contact_email') }}">{{ config('product.contact_email') }}</a>. Spørsmål om personvern og melding om brudd går til samme adresse.</p>

            <h2 id="processing">Vedlegg A: Behandlingen</h2>
            <ul>
                <li><strong>Formål:</strong> telle besøk og henvendelser på nettsidene dine, og vise tallene på dashbordet og i rapporten på e-post</li>
                <li><strong>Hva vi gjør:</strong> tar imot, regner om, lagrer, viser, sender rapporter og sletter</li>
                <li><strong>Hvem det gjelder:</strong> besøkende på nettsidene dine, og personer du gir tilgang eller sender rapporten til</li>
                <li><strong>Særlige kategorier:</strong> ingen. Tjenesten er ikke laget for slike opplysninger</li>
                <li><strong>Varighet:</strong> så lenge du har kontoen</li>
            </ul>
            <table>
                <thead><tr><th scope="col">Opplysning</th><th scope="col">Hvor lenge</th></tr></thead>
                <tbody>
                    @foreach ([
                        'IP-adresse og full nettleseridentitet (user agent)' => 'Brukes bare i det øyeblikket treffet kommer inn. Lagres ikke',
                        'Tilfeldig tall som brukes til å lage dagens besøkskode' => 'Til døgnet er over for alle nettstedene',
                        'Besøk: dagens besøkskode, tidspunkt, varighet, sider, henviser, kampanje, type enhet, nettleser, system, språk, omtrentlig by og land' => $days.' dager',
                        'Hendelser og kundevink: navn, tidspunkt, side og meta, som hvor på siden det skjedde og teksten på knappen' => $days.' dager',
                        'Summer per dag, uten enkeltbesøk' => 'Til nettstedet slettes',
                        'Mottakere av rapporten: e-postadresse, og navn hvis du oppgir det' => 'Til du fjerner mottakeren eller sletter nettstedet',
                        'Personer du inviterer: navn og e-postadresse' => 'Til du fjerner personen',
                        'Google Search Console, hvis du kobler det til: søkeord med tall, e-postadressen til Google-kontoen og en kryptert nøkkel' => 'Til du kobler fra eller sletter nettstedet',
                    ] as $what => $howLong)
                        <tr><td>{{ $what }}</td><td>{{ $howLong }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <p>Fristene gjelder databasen. Alt som slettes der, også det tilfeldige tallet, kan ligge i sikkerhetskopiene i opptil 30 dager til. Enkeltbesøk slettes automatisk. Stopper den nattlige jobben på grunn av en feil, slettes de så snart feilen er rettet.</p>

            <h2 id="subprocessors">Vedlegg B: Underleverandører</h2>
            <h3>UpCloud Oy, Helsinki, Finland (2431560-5)</h3>
            <ul>
                <li><strong>Hva de gjør:</strong> eier og drifter serveren der alt lagres, og tar sikkerhetskopi av den. Kopiene lagres i 30 dager</li>
                <li><strong>Hvor:</strong> Norge</li>
                <li><strong>Overføring ut av EØS:</strong> nei</li>
            </ul>
            <h3>Laravel Holdings Inc., New York, USA</h3>
            <ul>
                <li><strong>Hva de gjør:</strong> leverer Laravel Forge, som vi bruker til å sette opp og oppdatere serveren. Har administratortilgang til den</li>
                <li><strong>Hvor:</strong> USA</li>
                <li><strong>Overføring ut av EØS:</strong> opplysningene lagres ikke hos Laravel, men tilgangen gjør at de kan nås fra USA. Grunnlag: EU-U.S. Data Privacy Framework, som Laravel oppgir at de er sertifisert under</li>
            </ul>
            <h3>Mailgun Technologies, Inc. (Sinch), USA</h3>
            <ul>
                <li><strong>Hva de gjør:</strong> sender rapporter, invitasjoner og lenker for å velge passord. Får navn og e-postadresse til mottakeren og innholdet i e-posten. Mailgun oppgir at innholdet lagres i opptil 7 dager og leveringsloggen i 30 dager</li>
                <li><strong>Hvor:</strong> EU</li>
                <li><strong>Overføring ut av EØS:</strong> e-posten behandles og lagres i EU-regionen til Mailgun. Selskapet er amerikansk, så opplysningene kan nås fra USA, for eksempel ved kundestøtte. Grunnlag: EU-U.S. Data Privacy Framework, som Mailgun oppgir at de er sertifisert under</li>
            </ul>
            <p>Mailgun får ingen opplysninger om enkeltbesøk. Rapporten inneholder bare summer.</p>
            <p>Google er ikke underleverandøren vår. Kobler du til Search Console, henter vi tall fra din egen Google-konto, og sender ingenting om de besøkende til Google. Steder slås opp i en liste fra DB-IP som ligger på vår egen server, så DB-IP får heller ingen opplysninger.</p>

            <h2 id="security">Vedlegg C: Sikkerhetstiltak</h2>
            <h3>Minst mulig opplysninger</h3>
            <ul>
                <li>IP-adressen og den fulle nettleseridentiteten lagres ikke i databasen.</li>
                <li>Besøkskoden lages med et tilfeldig tall som byttes hver dag og slettes. Den kan ikke brukes til å følge noen fra dag til dag eller mellom nettsteder.</li>
                <li>Sporingskoden leser ikke det som skrives i skjemaer, og lagrer ikke noe i nettleseren.</li>
                <li>Meta-verdier som ligner e-postadresser eller telefonnumre, blir kastet.</li>
            </ul>
            <h3>Tilgang</h3>
            <ul>
                <li>Hver konto ser bare sine egne nettsteder. Inviterte ser bare det de er invitert til, og kan ikke endre noe.</li>
                <li>Passord lagres som en enveiskode (hash), og antall innloggingsforsøk er begrenset.</li>
                <li>Nøkkelen til Google Search Console er kryptert i databasen.</li>
                <li>Bare innehaveren av {{ $provider['name'] }} og Laravel Forge kan logge inn på serveren.</li>
            </ul>
            <h3>Drift</h3>
            <ul>
                <li>Trafikken til og fra {{ config('app.name') }} er kryptert (HTTPS).</li>
                <li>Opplysningene lagres i Norge.</li>
                <li>Endringer i koden testes automatisk før de tas i bruk.</li>
                <li>Webserveren logger ikke treffene fra sporingen, og dermed heller ikke IP-adressene til de besøkende.</li>
                <li>UpCloud tar sikkerhetskopi av serveren. Kopiene lagres i 30 dager.</li>
            </ul>
        </main>
    </div>
</x-base>
