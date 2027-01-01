---
title: Meta: send med egne opplysninger
summary: Korte, navngitte opplysninger som følger med sidevisninger, hendelser og kundevink, og som dashbordet teller opp for deg.
---
Meta er små merkelapper på det som telles. Med dem kan du svare på spørsmål som «hvilken avdeling gjaldt henvendelsene?» eller «kom kundevinkene fra produktsider eller blogginnlegg?».

![Kort nederst på dashbordet med ett kort per opplysning, og antall for hver verdi.](bilde:dashbord-meta "Hver opplysning får sitt eget kort nederst på dashbordet.")

## Det som kommer med av seg selv

To opplysninger fyller koden inn uten at du gjør noe:

| Opplysning | Hva det er |
| --- | --- |
| **Hvor på siden** | Delen av siden det ble trykket i: topp, meny, hovedinnhold, sidefelt, bunn eller dialog. |
| **Knapp** | Teksten på knappen som sendte et skjema, for eksempel «Send forespørsel». Aldri det som er skrevet i feltene. |

## Legg til egne

Skriv `data-site-meta-` og et navn du velger selv. Navnet blir overskriften på kortet i dashbordet.

### På en lenke, en knapp eller et skjema

```html
<a href="tel:55123456" data-site-meta-avdeling="Bergen">Ring Bergen</a>
```

### På en del av siden

Da gjelder det alt inni.

```html
<section data-site-meta-tjeneste="Bad">
    …
</section>
```

### På hele siden

Da følger opplysningen også med sidevisningen, ikke bare hendelsene.

```html
<body data-site-meta-sidetype="produkt">
```

### På kodelinjen

Da gjelder den alle treff fra nettstedet. Nyttig når samme nettsted finnes i flere utgaver.

```html
<script defer src="https://%adresse%/k.js" data-site="ID" data-site-meta-utgave="norsk"></script>
```

### Fra JavaScript

```js
window.siteEvent && siteEvent('Booket time', { lead: true, meta: { avdeling: 'Bergen' } });
```

## Når samme navn står flere steder

Det nærmeste vinner. Står `avdeling` både på lenken og på `<body>`, brukes verdien på lenken.

## Grenser

- Opptil ti opplysninger per treff.
- Navn på høyst 40 tegn, verdier på høyst 100.
- Verdier som inneholder en e-postadresse, eller sju sifre eller flere på rad, blir ikke lagret.

> **Merk:** Meta er for opplysninger om *nettsiden*, ikke om *personen*. Ikke send navn, kundenummer eller annet som peker på en bestemt person.

## Se tallene

- **På dashbordet** står ett kort per opplysning, med besøkende og kundevink for hver verdi.
- **I hele lista** bak et kort åpner du en rad for å se hva som fulgte med den, for eksempel hvor på siden folk trykket på telefonnummeret. Se [Se hele lista](hjelp:dashbordet/oversikt#se-hele-lista).
- **Inne i et kundevink** ser du verdiene for akkurat det kundevinket, og fordelingen for alle av samme type. Se [Inne i et kundevink](hjelp:kundevink/inne-i-et-kundevink).
- **Som filter**: trykk på en verdi for å se dashbordet bare for den.

## Ideer

| Spørsmål | Opplysning |
| --- | --- |
| Hvilken avdeling gjaldt det? | `avdeling` på hvert kontors telefonnummer |
| Hva slags side var de på? | `sidetype` på `<body>`: forside, tjeneste, blogg |
| Hvilken tjeneste var de interessert i? | `tjeneste` på hver del av tjenestesiden |
| Hvilken utgave av knappen virket best? | `variant` på knappen |
