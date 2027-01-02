@php($provider = config('product.provider'))
<x-base :canonical="canonical(route('terms'))" :title="'Vilkår for '.config('app.name')">
    <x-slot:head><x-own-tracking /></x-slot:head>
    <div class="landing" style="gap: 40px">
        <header class="top"><x-logo /></header>
        <main class="prose">
            <h1 style="font-size: 38px">Vilkår for {{ config('app.name') }}</h1>
            <p>Gjelder fra 1. januar 2027.</p>
            <h2>Hvem avtalen er mellom</h2>
            <p>{{ config('app.name') }} leveres av {{ $provider['name'] }}, org.nr. {{ $provider['number'] }} («vi»). Avtalen er med bedriften, byrået eller organisasjonen som har kontoen («du»). Tjenesten er laget for virksomheter, ikke for privat bruk. Den som oppretter kontoen, må ha lov til å gjøre det på vegne av virksomheten.</p>
            <h2>Tjenesten</h2>
            <p>{{ config('app.name') }} teller besøk og henvendelser på nettsiden din og viser dem på et dashbord og i en rapport på e-post. Tallene er så riktige vi får dem, men ingen nettstatistikk fanger opp alt. Bruk dem som en pekepinn, ikke som grunnlag for regnskap eller oppgjør.</p>
            <h2>Kontoen din</h2>
            <ul>
                <li>Oppgi riktige opplysninger, og hold passordet for deg selv.</li>
                <li>Du bestemmer hvem som får se tallene, og har ansvar for dem du inviterer eller gir en lenke til.</li>
                <li>Si fra til oss hvis du tror noen andre har kommet inn på kontoen.</li>
            </ul>
            <h2>Dette har du ansvar for</h2>
            <ul>
                <li>Legg bare sporingskoden på nettsteder du eier eller har lov til å måle.</li>
                <li>Følg reglene som gjelder for nettsiden din. Det er du som må fortelle de besøkende om statistikken og vurdere om du trenger samtykke.</li>
                <li>Ikke send oss navn, e-postadresser, helseopplysninger eller andre personopplysninger i egne hendelser, meta eller adresser.</li>
                <li>Ikke forsøk å få tilgang til andres tall, overbelaste tjenesten eller bruke den til noe ulovlig.</li>
            </ul>
            <h2>For webbyråer</h2>
            <p>Byrået er kunden vår, og har ansvar for avtalen med sine egne kunder. Byrået må ha lov fra kunden til å måle nettstedet. Vi kontakter ikke kundene til byrået for å selge direkte til dem. Kunder som selv tar kontakt med oss, kan kjøpe på egen hånd.</p>
            <h2>Dataene</h2>
            <p>Tallene fra nettstedet ditt er dine. Vi bruker dem til å levere tjenesten til deg, og selger dem ikke. Når vi behandler opplysninger om de besøkende, gjør vi det på dine vegne: du er behandlingsansvarlig, og vi er databehandler. Hva det innebærer, står i <a href="{{ route('dpa') }}">databehandleravtalen</a>, som er en del av vilkårene.</p>
            <p>Hva vi leser og lagrer, og hvor lenge, står på siden om <a href="{{ route('privacy') }}">personvern</a>.</p>
            <h2>Pris</h2>
            <p>Du betaler bare for det du har sagt ja til på forhånd. Endrer vi prisen, får du beskjed på e-post minst 30 dager før, og kan si opp før den nye prisen gjelder.</p>
            <h2>Drift og endringer</h2>
            <p>Vi gjør det vi kan for at tjenesten virker, men lover ikke at den alltid er tilgjengelig eller uten feil. Vi kan endre, legge til og fjerne funksjoner. Fjerner vi noe viktig, sier vi fra i god tid.</p>
            <h2>Når avtalen slutter</h2>
            <ul>
                <li>Du kan slutte når du vil. Fjern sporingskoden, og slett nettstedet under Innstillinger. Da slettes tallene, og det kan ikke angres. Sikkerhetskopiene slettes i løpet av 30 dager. Ta kontakt for å slette selve kontoen.</li>
                <li>Vi kan si opp avtalen med 30 dagers varsel på e-post.</li>
                <li>Vi kan stenge kontoen med en gang ved alvorlig brudd på vilkårene, eller når det er nødvendig for å beskytte tjenesten eller andre.</li>
            </ul>
            <h2>Ansvar</h2>
            <p>Vi er ikke ansvarlige for indirekte tap, som tapt omsetning, tapte kunder eller beslutninger tatt på grunnlag av tallene. Det samlede ansvaret vårt er begrenset til det du har betalt oss de siste tolv månedene. Begrensningene gjelder ikke ved forsett eller grov uaktsomhet, eller der loven ikke tillater dem.</p>
            <h2>Endringer i vilkårene</h2>
            <p>Endrer vi noe som har betydning for deg, får du beskjed på e-post minst 30 dager før. Er du ikke enig, kan du si opp før endringen gjelder.</p>
            <h2>Lov og tvister</h2>
            <p>Avtalen følger norsk rett. Blir vi uenige, prøver vi først å løse det sammen. Går ikke det, avgjøres saken av Hordaland tingrett.</p>
            <h2>Kontakt</h2>
            <p>{{ $provider['name'] }}, org.nr. {{ $provider['number'] }}, <a href="mailto:{{ config('product.contact_email') }}">{{ config('product.contact_email') }}</a></p>
        </main>
    </div>
</x-base>
