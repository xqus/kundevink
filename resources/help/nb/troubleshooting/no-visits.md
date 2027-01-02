---
title: Ingen besøk i dashbordet
summary: Koden er lagt inn, men tallene står på null. Gå gjennom disse punktene i rekkefølge.
---
## 1. Ser du dine egne besøk? {#own-visits}

Åpne nettsiden i et **privat vindu**, eller på mobilen med mobilnett. Kommer besøket da, er det en reklameblokker eller et sporingsvern i din vanlige nettleser som stopper koden. Da virker alt som det skal for de fleste besøkende.

## 2. Ligger koden på siden? {#code-on-the-page}

Åpne nettsiden, høyreklikk og velg **Vis sidekilde**. Søk etter `k.js`.

- **Finner du den ikke**, er den ikke lagt inn, eller en hurtigbuffer viser en gammel utgave av siden. Tøm bufferen i publiseringsverktøyet.
- **Finner du den**, gå videre.

Linjen skal se slik ut, med din egen kode:

```html
<script defer src="https://%host%/k.js" data-site="ID"></script>
```

## 3. Stemmer adressen? {#address-matches}

Treff blir avvist når adressen til siden ikke hører til nettstedet du har lagt til. Sjekk **Nettadresse** under Innstillinger, på siden **Nettstedet**.

- `eksempel.no` og `www.eksempel.no` regnes som det samme.
- Et underdomene som `butikk.eksempel.no` er et annet nettsted, og må legges til for seg.
- En testadresse hos webhotellet, som `eksempel.webhotell.example`, er også en annen adresse.
- Har nettsiden byttet domene, må adressen endres.

## 4. Blir treffet sendt? {#hit-is-sent}

Åpne utviklerverktøyet (F12), velg **Nettverk**, og last siden på nytt.

| Du ser | Betyr |
| --- | --- |
| `k.js` med status 200, og `h` med status 204 | Alt virker. Vent et halvt minutt og oppdater dashbordet. |
| `k.js` er blokkert, eller mangler | En blokkering i nettleseren, eller sikkerhetsregler på nettsiden. Se [Sikkerhetsregler (CSP)](help:troubleshooting/csp). |
| `k.js` lastes, men ingen `h` | Siden er holdt utenfor med `data-pages`, eller koden mangler `data-site`. |
| `h` med status 404 | Koden til nettstedet er feil. Kopier linjen på nytt fra **Sporingskode** under Innstillinger. |
| `h` med status 422 | Adressen til siden hører ikke til nettstedet. Se punkt 3. |
| `h` med status 429 | For mange treff fra deg på kort tid. Vent et minutt. |

## 5. Har du ventet litt? {#waited}

Treff behandles hvert tiende sekund. Dashbordet oppdaterer seg ikke selv. Trykk på pilene i ring øverst til venstre.

## 6. Ser du på riktig periode og uten filter? {#right-period}

Sjekk at perioden inkluderer i dag, og at det ikke står et filter over grafen.

## Tallene stoppet plutselig {#stopped-suddenly}

Har det virket før, har noe endret seg på nettsiden:

- Et nytt tema eller en ny mal uten kodelinjen.
- Et tillegg for hurtigbuffer eller «optimalisering» som slår sammen eller utsetter kode.
- Nye sikkerhetsregler.
- Et samtykkeverktøy som nå holder koden tilbake.

## Tallene er mye lavere enn i et annet verktøy {#lower-than-another-tool}

Det er som regel ikke en feil. Se [Hvorfor tallene er ulike](help:counting-visits/why-numbers-differ).

## Fortsatt ingenting? {#still-nothing}

Se selv hva nettsiden sender, steg for steg, i [Sjekk at det virker](help:getting-started/check-it-works#see-what-is-sent).

Får du det fortsatt ikke til, skriv til [%contact%](mailto:%contact%) og fortell hvilken nettside det gjelder.
