---
title: Blokkering og VPN
search: Reklameblokkering og VPN: hva beskytter de egentlig mot?
summary: Innholdsblokkering stopper sporere før de lastes. En VPN skjuler IP-adressen. De løser to ulike problemer.
---
## Innholdsblokkering {#content-blocking}

En innholdsblokkering, ofte kalt reklameblokker, stopper forespørsler til kjente sporere og annonsenettverk før de sendes. Det er det mest effektive enkelttiltaket mot sporing, og sidene lastes raskere.

### I nettleseren {#in-the-browser}

- **uBlock Origin** er gratis, åpen kildekode og godt ansett. Den finnes i full utgave for Firefox. I Chrome finnes en forenklet utgave, fordi Chrome har begrenset hva tillegg kan gjøre.
- **Brave** har blokkering innebygd.
- **Safari** på iPhone, iPad og Mac bruker innholdsblokkere fra App Store.

Installer fra den offisielle butikken for tillegg, og sjekk at navnet stemmer. Det finnes etterligninger.

### I nettverket {#in-the-network}

Du kan også blokkere for hele huset, også for TV-en og appene på mobilen:

- **En DNS-tjeneste med filter.** Du bytter én innstilling i ruteren eller på enheten. Eksempler er NextDNS, AdGuard DNS og Quad9, som blokkerer kjente skadelige nettsteder.
- **Pi-hole** er en liten boks du setter opp selv hjemme.

### Når en nettside slutter å virke {#when-a-site-breaks}

Blokkering tar av og til for mye. Alle verktøyene har en knapp for å slå av blokkeringen for én nettside.

## VPN {#vpn}

En VPN sender all trafikken din gjennom en server hos VPN-leverandøren. Nettsidene ser leverandørens IP-adresse i stedet for din.

### Det en VPN gjør {#what-a-vpn-does}

- Skjuler IP-adressen din, og dermed omtrent hvor du er, for nettsidene du besøker.
- Skjuler hva du gjør for den som eier nettet du er på. Nyttig på åpne nett på kafeer, hoteller og flyplasser.

### Det en VPN ikke gjør {#what-a-vpn-does-not}

- **Stopper ikke informasjonskapsler, fingeravtrykk eller piksler.** Er du logget inn, vet nettstedet fortsatt hvem du er.
- **Gjør deg ikke anonym.** Du flytter tilliten fra nettleverandøren din til VPN-leverandøren, som nå ser all trafikken din.
- **Verner ikke mot svindel og skadevare.**

### Velg med omhu {#choose-carefully}

En dårlig VPN er verre enn ingen. Se etter en leverandør som tar betalt, som har latt uavhengige gå gjennom påstandene sine, og som er tydelig på hvem som eier selskapet. Vær skeptisk til gratis VPN-tjenester. Driften koster penger, og de må tjenes inn et sted.

## Hva med Tor? {#tor}

Tor sender trafikken gjennom flere ledd, slik at ingen enkelt ledd vet både hvem du er og hva du besøker. Det gir sterkere vern enn en VPN, men er tregere, og mange nettsteder virker dårlig. For de fleste er det mer enn det trengs til hverdags.

## E-post {#email}

Slå av automatisk lasting av bilder i e-postprogrammet ditt. Da virker ikke sporingspiksler i e-post. Apple Mail har et eget personvernvalg som henter bildene slik at avsenderen ikke ser deg.

## Hva som gir mest {#what-helps-most}

| Tiltak | Innsats | Virkning |
| --- | --- | --- |
| En nettleser med sporingsvern | Liten | Stor |
| Innholdsblokkering | Liten | Stor |
| Si nei i samtykkebokser | Liten, hver gang | Middels |
| DNS med filter | Middels | Middels, også for apper |
| VPN | Middels, koster penger | Liten mot sporing, stor på åpne nett |
