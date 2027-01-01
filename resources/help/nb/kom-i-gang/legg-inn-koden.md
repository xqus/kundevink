---
title: Legg inn sporingskoden
search: Legg inn sporingskoden på nettsiden
summary: Én linje i toppen av nettsiden er alt som skal til. Slik finner du den, og slik limer du den inn.
---
## 1. Legg til nettstedet

Logg inn og velg **Legg til nettsted**. Skriv et navn og nettadressen, for eksempel `eksempel-rorlegger.no`. Du trenger ikke skrive `https://` eller `www`.

Velg også **tidssone**: byen som er nærmest dem nettstedet er for. Den bestemmer når en dag begynner, og når mandagsmailen kommer.

![Skjemaet for å legge til et nettsted, med navn, nettadresse og tidssone.](bilde:nytt-nettsted)

> **Merk:** Adressen må stemme med der nettsiden faktisk ligger. Treff fra andre adresser blir avvist, slik at ingen andre kan sende tall inn på ditt nettsted.

## 2. Kopier kodelinjen

Under **Innstillinger** finner du kodelinjen til nettstedet. Trykk **Kopier**.

![Innstillinger-siden med kortet Sporingskode, som viser kodelinjen og en Kopier-knapp.](bilde:innstillinger-kode "Kodelinjen er lik på alle sidene på nettstedet.")

Linjen ser slik ut. `ID` er byttet ut med din egen kode:

```html
<script defer src="https://%adresse%/k.js" data-site="ID"></script>
```

## 3. Lim den inn i toppen av alle sidene

Linjen skal inn i `<head>` på alle sidene, altså delen av nettsiden som ikke vises, men som forteller nettleseren hva den skal hente.

- Har du laget nettsiden selv, limer du linjen inn i malen som alle sidene bruker.
- Bruker du WordPress, Wix, Squarespace, Shopify eller Webflow, står det hvor du gjør det i [WordPress, Wix, Squarespace og andre](hjelp:kom-i-gang/nettsidebyggere).
- Har et byrå laget nettsiden, kan du sende dem linjen. Det er en jobb på fem minutter.

Ordet `defer` betyr at koden lastes uten å forsinke resten av siden.

## 4. Åpne nettsiden

Åpne nettsiden i en ny fane, og gå tilbake til dashbordet. Det første besøket kommer i løpet av et halvt minutt. Kommer det ikke, se [Sjekk at det virker](hjelp:kom-i-gang/sjekk-at-det-virker).

## Valg du kan gjøre på kodelinjen

### Tell bare noen av sidene

Krever deler av nettstedet innlogging, bør du ikke telle dem. Legg til `data-pages` med sidene som skal telles, med mellomrom mellom. En stjerne betyr «alt som begynner med».

```html
<script defer src="https://%adresse%/k.js" data-site="ID" data-pages="/ /priser /hjelp*"></script>
```

Fra de andre sidene sendes ingenting. Mer om dette i [Innlogging og apper](hjelp:feilsoking/innlogging-og-apper).

### Send med egne opplysninger

Med `data-site-meta-…` på kodelinjen får alle treff fra nettstedet en opplysning med seg. Se [Meta](hjelp:kundevink/meta).

## Husk personvernerklæringen

Nevn statistikken i personvernerklæringen på nettsiden din. Et forslag til tekst finner du i [Personvernerklæringen](hjelp:personvern/personvernerklaeringen). Om du også må be om samtykke, kan du lese om i [Samtykke](hjelp:personvern/samtykke).
