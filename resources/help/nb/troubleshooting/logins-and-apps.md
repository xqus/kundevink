---
title: Innlogging og apper
summary: Slik teller du bare de åpne sidene når resten krever innlogging, og slik virker tellingen på nettsider som er bygget som en app.
---
## Tell bare de åpne sidene {#count-only-open-pages}

Har nettstedet en del som krever innlogging, som en kundeportal eller en nettbank, bør du ikke telle den. Sidene der kan ha adresser og titler som sier noe om kunden.

Legg `data-pages` på kodelinjen, med sidene som *skal* telles:

```html
<script defer src="https://%adresse%/k.js" data-site="ID" data-pages="/ /priser /hjelp* /kontakt"></script>
```

### Slik skriver du lista {#writing-the-list}

- Skill sidene med mellomrom.
- Skriv stien slik den står i adressefeltet, fra første skråstrek.
- En stjerne til slutt betyr «alt som begynner med». `/hjelp*` gjelder `/hjelp`, `/hjelp/sporsmal` og `/hjelpesider`.
- Uten stjerne må stien stemme nøyaktig.

### Hva som skjer på de andre sidene {#other-pages}

**Ingenting sendes.** Ikke adressen, ikke tittelen, ikke trykk, ikke tid.

Når noen går fra en side som ikke telles, til en som telles, sendes heller ikke tittelen fra siden de kom fra.

### Hendelser fra kode {#events-from-code}

Kaller du `siteEvent()` fra en side som ikke telles, blir hendelsen talt, men den knyttes til den siste siden som fikk telles. Adressen til den lukkede siden sendes aldri.

Det er nyttig når noe viktig skjer innenfor, for eksempel at en bestilling ble fullført:

```js
window.siteEvent && siteEvent('Fullførte bestilling', { lead: true });
```

## Nettsider som er bygget som en app {#single-page-apps}

Nettsider laget med React, Vue, Svelte, Next.js, Nuxt og lignende laster ikke en ny side når du trykker på en lenke. De bytter innholdet og endrer adressen.

Koden merker det selv. Hver gang stien i adressen endres, telles en ny sidevisning, med den nye tittelen.

### Greit å vite {#good-to-know}

- **Bare stien teller.** Endringer bak spørsmålstegnet eller bak `#` gir ikke en ny sidevisning.
- **Tittelen leses et øyeblikk etter byttet**, så appen rekker å sette den.
- **Legg kodelinjen i malen som lastes først**, ikke i en del som lastes inn senere.
- **Adresser med `#` som sti**, som `/#/priser`, telles som én side. Bruk vanlige adresser om du kan.

## Flere domener {#several-domains}

Går kundereisen over flere domener, for eksempel fra nettsiden til en bookingløsning hos en leverandør, er det to nettsteder. Vi kan ikke se at det er samme besøk.

Kan du legge kodelinjen på begge, legger du til begge som nettsteder. Kan du ikke, teller du trykket på lenken ut:

```html
<a href="https://booking.example/eksempel" data-site-event="Gikk til booking" data-site-lead>Bestill time</a>
```

## Forhåndsvisning og testmiljø {#preview-and-staging}

Testadresser som `test.eksempel.no` er andre adresser enn nettstedet, og treff derfra blir avvist. Det er som regel det du vil.
