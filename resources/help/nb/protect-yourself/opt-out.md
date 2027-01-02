---
title: Slipp å bli talt av %name%
search: Slipp å bli talt av %name%
summary: Du har besøkt en nettside som bruker %name%. Her er hva som ble registrert, og hvordan du slipper å bli talt.
---
Denne siden er for deg som har besøkt en nettside som bruker %name%, og lurer på hva det betyr for deg.

## Hva som ble registrert {#what-was-recorded}

Da du åpnet siden, fikk vi vite:

- hvilken side du åpnet, og hvilket nettsted du kom fra
- type enhet, nettleser og system, uten versjoner
- omtrentlig by og land
- om du trykket på telefonnummeret eller e-postadressen, eller sendte et skjema

Vi lagret **ikke** IP-adressen din sammen med besøket, og ikke noe du skrev. Bare hvis noe gikk galt, kan adressen stå i [feilloggen](help:privacy/what-we-collect#error-log). Vi satte ingen informasjonskapsler og lagret ingenting i nettleseren din.

Hele lista står i [Hva vi leser og lagrer](help:privacy/what-we-collect).

## Kan dere se hvem jeg er? {#can-you-see-who-i-am}

Nei. Vi har ingenting som sier hvem du er, og ingenting å slå opp på.

Vi kan heller ikke kjenne deg igjen i morgen, eller se at du har vært på to ulike nettsteder som bruker %name%. Hvorfor står i [Telling uten informasjonskapsler](help:counting-visits/cookieless).

## Slik slipper du å bli talt {#how-to-opt-out}

### Med en innholdsblokkering {#content-blocker}

Har du uBlock Origin eller en lignende blokkering, kan du legge til en regel som stopper koden vår på alle nettsteder:

```text
||%host%^$third-party
```

Noen blokkeringslister stopper oss allerede.

### Ved å slå av JavaScript {#disable-javascript}

Statistikken virker bare når nettleseren kjører kode. Uten JavaScript sendes ingenting. Det fører riktignok til at mange nettsider slutter å virke.

### Signaler fra nettleseren {#browser-signals}

Koden vår leser i dag ikke signalene «Do Not Track» og «Global Privacy Control». Den behandler alle besøkende likt, og lagrer det samme om alle. Vi sier det rett ut, så du ikke stoler på et signal som ikke blir lest.

## Kan jeg få slettet det dere har om meg? {#deletion}

Vi har ikke noe som kan knyttes til deg, så det finnes ikke noe vi kan finne fram og slette for akkurat deg. Enkeltbesøk slettes uansett etter %days% dager.

## Hvem har ansvaret? {#who-is-responsible}

Nettsiden du besøkte, har valgt å bruke %name%, og er ansvarlig for statistikken sin. Har du spørsmål om hvorfor de teller besøk, er det dem du skal spørre. Personvernerklæringen deres skal fortelle om det.

Har du spørsmål om hvordan verktøyet virker, finner du det i denne hjelpen.
