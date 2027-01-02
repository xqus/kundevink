---
title: Egne besøk
summary: Dine egne besøk telles som alle andres. Slik holder du dem ute når du vil.
---
Vi vet ikke hvem som besøker nettsiden, og derfor heller ikke at det er deg. Dine egne besøk telles som alle andre.

For de fleste betyr det lite. Er du mye inne på din egen nettside, og tallene er små, kan det likevel synes.

## Hold deg selv utenfor {#exclude-yourself}

Det enkleste er å blokkere koden i din egen nettleser.

### Med en innholdsblokkering {#content-blocker}

Har du uBlock Origin eller lignende, legger du til denne regelen under «Mine filtre». Den stopper koden bare på ditt eget nettsted:

```text
||%host%^$domain=eksempel-rorlegger.no
```

Bytt ut adressen til slutt med din egen.

Husk at du da ikke ser dine egne besøk når du vil teste at noe virker. Bruk et privat vindu uten tillegg til det.

### Med en egen nettleser {#separate-browser}

Bruk én nettleser til å jobbe med nettsiden, med blokkering, og en annen til alt annet.

## Hvorfor det ikke finnes en knapp for det {#why-no-button}

Andre verktøy løser dette på to måter, og begge strider mot hvordan vi har valgt å lage %name%:

- **Å utelate en IP-adresse** krever at vi lagrer adressen din og sammenligner alle treff med den.
- **Å merke nettleseren din** krever at vi lagrer noe i den, på kundens nettside.

## Ansatte på kontoret {#office-staff}

Alle på kontoret telles også. Er nettsiden startsiden i nettleseren på jobben, gir det mange besøk uten kundevink. Bytt startside, eller sett opp en blokkering i nettverket på kontoret.

## Se om det er dere {#check-if-it-is-you}

Åpne [lista over byer](help:dashboard/places-and-devices#cities-and-countries), og trykk på byen deres for å se bare besøk derfra. Mange besøk fra samme sted, på samme enhet og nettleser, uten henviser, er sannsynligvis dere selv. Husk at [stedet er omtrentlig](help:counting-visits/location-accuracy).

## Trykk du gjør når du tester {#test-clicks}

Kundevink du lager mens du tester, blir stående. Det finnes ingen måte å slette enkeltkundevink på. Noter gjerne når du testet, så vet du hvilke som er dine.
