---
title: Sjekk at det virker
summary: Slik ser du at koden er på plass og at kundevink blir talt.
---
## Se etter det første besøket {#first-visit}

Åpne nettsiden din i en ny fane, og gå til dashbordet. I løpet av et halvt minutt står besøket der. Under **Innstillinger**, på siden **Sporingskode**, står det også når det første besøket kom.

Før det første besøket har kommet, viser dashbordet kodelinjen og teksten «Vi venter på det første besøket».

## Prøv et kundevink {#try-a-lead}

Trykk på telefonnummeret eller e-postadressen på nettsiden din. Åpne så **Kundevink** i menyen. Trykket skal stå øverst i lista.

> **Merk:** Telefonnummeret må være en lenke for at trykket skal telles. Står nummeret bare som tekst, skjer det ingenting når noen trykker på det, og da er det heller ingenting å telle. Se [Kundevink mangler](help:troubleshooting/missing-leads).

## Se selv hva som sendes {#see-what-is-sent}

Vil du se treffene fra din egen nettside, kan du bruke utviklerverktøyet i nettleseren:

1. Åpne nettsiden, og trykk F12 (på Mac: Alt + Cmd + I).
2. Velg fanen **Nettverk** (*Network*).
3. Last siden på nytt. Du skal se en forespørsel til `k.js`, og rett etter en forespørsel som heter `h`.
4. Trykk på `h` og se på innholdet. Det er alt vi får.

Et treff ser slik ut:

```json
{ "site": "ID", "type": "view", "url": "https://eksempel-rorlegger.no/priser", "referrer": "https://www.google.com", "title": "Priser" }
```

Hva hvert felt er, står i [Hva vi leser og lagrer](help:privacy/what-we-collect).

## Kommer det ingenting? {#nothing-arrives}

Gå til [Ingen besøk i dashbordet](help:troubleshooting/no-visits). De vanligste årsakene er en reklameblokker i din egen nettleser, feil nettadresse på nettstedet, eller sikkerhetsregler på nettsiden som stopper koden.
