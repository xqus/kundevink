---
title: Telling uten informasjonskapsler
search: Nettstatistikk uten informasjonskapsler (cookies): slik virker det
summary: Slik skiller vi besøkende fra hverandre i ett døgn, uten å lagre noe i nettleseren og uten å kunne kjenne dem igjen dagen etter.
---
%name% setter ingen informasjonskapsler og lagrer ingenting i nettleseren til den som besøker nettsiden din. Likevel kan vi telle besøkende. Slik gjør vi det.

![IP-adressen, nettleserens navn og dagens hemmelige tall blandes til en kode. Koden lagres, ingrediensene kastes, og det hemmelige tallet slettes når døgnet er over.](drawing:visit-code)

## Dagens kode {#daily-code}

Når et treff kommer inn, lager vi en kode av fire ting:

1. hvilket nettsted treffet gjelder
2. IP-adressen
3. nettleserens navn og versjon, slik nettleseren selv oppgir det
4. et langt, tilfeldig tall som bare finnes hos oss, og som er nytt hver dag

Alt dette kvernes gjennom en regneoperasjon som bare går én vei. Ut kommer en kode som `9f2c41…`. Samme nettleser gir samme kode resten av dagen, så vi kan se at to sidevisninger hører sammen.

Vil du ha algoritmen, et regneeksempel og alle detaljene, les [Besøkskoden, teknisk forklart](help:counting-visits/visitor-code).

## Hva som lagres, og hva som kastes {#stored-and-discarded}

| | Lagres? |
| --- | --- |
| Koden | Ja, sammen med besøket. |
| IP-adressen | Nei. Den brukes i minnet i det øyeblikket treffet kommer inn, og kastes. |
| Nettleserens fulle navn | Nei. Vi beholder bare «Safari», «iOS» og «Mobil». |
| Dagens tilfeldige tall | Til døgnet er over. Da slettes det. En kopi kan ligge i sikkerhetskopien i 30 dager til. |

## Hvorfor koden ikke kan føres tilbake {#why-irreversible}

Regneoperasjonen kan ikke kjøres baklengs. Ingen kan ta koden og regne seg fram til IP-adressen.

Noen kunne likevel prøvd seg fram: regnet ut koden for alle tenkelige IP-adresser og sett hvilken som passet. Det er her det tilfeldige tallet kommer inn. Uten det er gjettingen umulig, og tallet slettes når døgnet er over. Når også sikkerhetskopiene er slettet, etter 30 dager, kan heller ikke vi finne tilbake.

## Hvorfor ingen kan følges fra dag til dag {#not-across-days}

Neste dag er det tilfeldige tallet nytt. Samme nettleser får en helt annen kode, uten noen sammenheng med den i går. Det er ikke en regel vi har bestemt oss for å følge. Det er slik regnestykket virker.

## Hvorfor ingen kan følges fra nettsted til nettsted {#not-across-sites}

Nettstedet er en del av ingrediensene. Samme person på to nettsteder som begge bruker %name%, får to ulike koder. Vi kan ikke se at det er samme person, og det kan ingen andre heller.

## Hva det koster {#the-cost}

Måten har en pris, og den skal du kjenne til:

- **Besøkende telles per dag.** En uke er summen av dagene. Se [Besøkende, besøk og sidevisninger](help:counting-visits/visitors-visits-page-views).
- **Vi vet ikke om noen er ny eller har vært her før.** «Nye og tilbakevendende» finnes derfor ikke.
- **Folk bak samme nett med helt like nettlesere kan bli slått sammen.** Det gjelder for eksempel like nettbrett på en skole.
- **Bytter noen nett midt i et besøk**, fra wifi til mobilnett, ser det ut som to besøkende.

For en liten bedrift betyr dette lite. Spørsmålet er sjelden «hvor mange unike personer var innom i mars», men «ringer det flere enn før».

## Er det anonymt? {#is-it-anonymous}

Vi er forsiktige med det ordet. IP-adressen er en personopplysning, og vi behandler den i det korte øyeblikket treffet kommer inn, selv om vi ikke lagrer den. Det vi lagrer, er laget for at det ikke skal kunne knyttes til en person. Så lenge dagens tilfeldige tall finnes, kan likevel en kjent IP-adresse prøves mot koden. Se [Kan koden føres tilbake?](help:counting-visits/visitor-code#can-it-be-reversed)

Hva dette betyr for reglene, står i [Samtykke](help:privacy/consent). Der skriver vi også rett ut hva vi ikke kan love.
