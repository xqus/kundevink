---
title: Sjekk at det virker
summary: Tre måter å se at koden er på plass og at kundevink blir talt.
---
## Se etter det første besøket

Åpne nettsiden din i en ny fane, og gå til dashbordet. I løpet av et halvt minutt står besøket der. Under **Innstillinger** står det også når det første besøket kom.

Før det første besøket har kommet, viser dashbordet kodelinjen og teksten «Vi venter på det første besøket».

## Prøv et kundevink

Trykk på telefonnummeret eller e-postadressen på nettsiden din. Åpne så **Kundevink** i menyen. Trykket skal stå øverst i lista.

> **Merk:** Telefonnummeret må være en lenke for at trykket skal telles. Står nummeret bare som tekst, skjer det ingenting når noen trykker på det, og da er det heller ingenting å telle. Se [Kundevink mangler](hjelp:feilsoking/kundevink-mangler).

## Prøv på demosiden

Demosiden er en oppdiktet nettside som kjører den samme koden, og som viser hva som blir sendt mens du trykker. Den har telefonnummer, e-post, skjema, merkede knapper og en takkeside, plassert i topp, meny, hovedinnhold og bunn.

![Demosiden: en oppdiktet nettside med lenker og knapper som kan prøves.](bilde:demo "Demosiden viser hvert treff idet det sendes.")

[Åpne demosiden](/demo)

Vil du se treffene i ditt eget dashbord, må nettstedet være lagt til med samme adresse som demosiden ligger på. For de fleste er demosiden derfor et sted å se *hva* som sendes, ikke et sted å teste sitt eget nettsted.

## Se selv hva som sendes

Vil du se treffene fra din egen nettside, kan du bruke utviklerverktøyet i nettleseren:

1. Åpne nettsiden, og trykk F12 (på Mac: Alt + Cmd + I).
2. Velg fanen **Nettverk** (*Network*).
3. Last siden på nytt. Du skal se en forespørsel til `k.js`, og rett etter en forespørsel som heter `h`.
4. Trykk på `h` og se på innholdet. Det er alt vi får.

Et treff ser slik ut:

```json
{ "site": "ID", "type": "view", "url": "https://eksempel-rorlegger.no/priser", "referrer": "https://www.google.com", "title": "Priser" }
```

Hva hvert felt er, står i [Hva vi leser og lagrer](hjelp:personvern/hva-vi-leser-og-lagrer).

## Kommer det ingenting?

Gå til [Ingen besøk i dashbordet](hjelp:feilsoking/ingen-besok). De vanligste årsakene er en reklameblokker i din egen nettleser, feil nettadresse på nettstedet, eller sikkerhetsregler på nettsiden som stopper koden.
