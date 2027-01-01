---
title: Slik virker nettstatistikk
search: Slik virker nettstatistikk: hvordan besøk på en nettside telles
summary: Hva som egentlig skjer når et verktøy «teller besøk», forklart uten faguttrykk.
---
Nesten alle verktøy for nettstatistikk virker på en av to måter. Når du kjenner forskjellen, blir tallene lettere å stole på, og lettere å tvile på når det trengs.

## To måter å telle på {#two-ways}

### Kode på siden {#page-script}

En liten kodebit ligger på nettsiden. Når noen åpner siden, kjører koden i nettleseren deres og sender en melding til statistikkverktøyet: «denne siden ble åpnet».

Slik virker %navn%, Google Analytics, Matomo, Plausible, Pirsch og de fleste andre.

- **Fordel:** Koden kjører bare i ekte nettlesere, så de fleste roboter faller bort av seg selv. Den kan også se ting serveren ikke ser, som trykk på telefonnummeret.
- **Ulempe:** Besøkende som blokkerer koden, telles ikke.

### Serverlogger {#server-logs}

Serveren som nettsiden ligger på, skriver en linje for hver forespørsel den får. Et program leser loggen og teller.

- **Fordel:** Alt telles, også besøkende som blokkerer kode.
- **Ulempe:** Alt telles, også roboter, og de er ofte flertallet. Loggen inneholder dessuten IP-adresser, og ser ikke hva folk trykker på.

## Hva et treff inneholder {#what-a-hit-contains}

![Fire steg: nettsiden din, kodelinjen som sender et treff, serveren som teller og kaster IP-adressen, og dashbordet.](tegning:flyt)

Når koden sender et treff, forteller den hvilken side som ble åpnet, og hvor besøket kom fra. Resten leser mottakeren ut av selve forespørselen: hva slags nettleser det er, hvilket språk den står på, og hvilken IP-adresse den kom fra.

Ut fra dette lager verktøyet statistikken:

| Opplysning | Blir til |
| --- | --- |
| Adressen til siden | Sider, inngang og utgang |
| Henviseren | Henvisere og kanaler |
| Merkelapper i lenken | Kampanjer |
| Nettleserens navn | Enhet, nettleser og system |
| IP-adressen | Omtrentlig sted, og hjelp til å skille besøkende fra hverandre |

## Det vanskelige: å kjenne igjen en besøkende {#recognising-a-visitor}

Å telle sidevisninger er lett. Det vanskelige er å vite om to sidevisninger kom fra *samme* person. Uten det kan du ikke telle besøkende eller besøk.

Det finnes tre måter å gjøre det på:

1. **Informasjonskapsler.** Verktøyet lagrer et nummer i nettleseren og kjenner den igjen neste gang, ofte i måneder eller år.
2. **Fingeravtrykk.** Verktøyet samler så mange kjennetegn ved nettleseren at kombinasjonen blir unik, og kjenner den igjen uten å lagre noe.
3. **En kode som byttes hver dag.** Verktøyet lager en kode av IP-adressen og nettleserens navn, blandet med et hemmelig tall som slettes når døgnet er over. Koden virker i ett døgn. Etter det kan ingen kjennes igjen.

%navn% bruker den tredje. Se [Telling uten informasjonskapsler](help:counting-visits/cookieless).

## Ingen tall er fasiten {#no-number-is-the-truth}

Uansett måte er nettstatistikk et anslag. Noen blokkerer koden, noen deler nettleser, noen bruker tre enheter. To verktøy på samme nettside viser aldri helt det samme.

Det viktige er derfor ikke det nøyaktige tallet, men **utviklingen**: går det opp eller ned, og hva gir henvendelser? Så lenge du måler på samme måte hver uke, er sammenligningen til å stole på.

Les videre i [Hvorfor tallene er ulike](help:counting-visits/why-numbers-differ).
