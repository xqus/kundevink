---
title: Merk egne kundevink og hendelser
summary: Tell trykk på hvilken som helst knapp eller lenke ved å legge til ett ord i nettsiden.
---
Alt som kan trykkes på, kan telles. Du legger til `data-site-event` med navnet du vil se i statistikken. Navnet velger du fritt.


## Kundevink eller annen hendelse? {#lead-or-event}

- Med `data-site-lead` telles det som et **kundevink**.
- Uten havner det under **Andre hendelser**.

Det er koden som avgjør. Vil du ombestemme deg, legger du til eller fjerner `data-site-lead`. Endringen gjelder fra da av. Vil du følge en hendelse uten at den er et kundevink, lager du et [mål](help:events/goals) av den.

## En lenke eller knapp {#link-or-button}

```html
<a href="/befaring" data-site-event="Bestilte befaring" data-site-lead>Bestill befaring</a>
```

```html
<button data-site-event="Åpnet chatten" data-site-lead>Chat med oss</button>
```

Merkingen kan også stå på noe rundt det som trykkes på. Da gjelder den alt inni.

## Et skjema med eget navn {#form}

```html
<form data-site-event="Ba om pristilbud" data-site-lead>
```

Skjemaet telles da som «Ba om pristilbud» i stedet for «Sendte skjema». Du kan også merke selve send-knappen, hvis ett skjema har flere knapper som betyr ulike ting.

## En takkeside {#thank-you-page}

Noen ganger kan vi ikke se selve handlingen, for eksempel når skjemaet ligger i en ramme fra et annet nettsted, eller når betalingen skjer hos en betalingstjeneste. Da teller du i stedet at takkesiden ble vist:

```html
<div data-site-event-view="Fullførte bestilling" data-site-lead></div>
```

Kan du ikke endre nettsiden, lager du heller et [mål](help:events/goals) med adressen til takkesiden. Bruk bare en av måtene, ellers telles det to ganger.

Legg linjen hvor som helst på siden kunden kommer til etterpå. Hendelsen telles idet siden åpnes.

> **Merk:** Pass på at takkesiden bare kan nås etter at handlingen er gjort. Lenker du til den fra menyen, teller du feil.

## Noe som ikke er en henvendelse {#not-a-lead}

```html
<a href="/prisliste.pdf" data-site-event="Lastet ned prisliste">Prisliste</a>
```

Uten `data-site-lead` telles det under «Andre hendelser».

## Noe som ikke skal telles {#ignore}

```html
<a href="tel:22334455" data-site-ignore>Vakttelefon for ansatte</a>
```

## Gode navn {#good-names}

- Skriv hva den besøkende *gjorde*: «Bestilte befaring», ikke «Befaringsknapp».
- Bruk samme navn på knapper som gjør det samme. Da telles de sammen, og [plasseringen](help:events/inside-a-lead) viser hvilken som ble brukt.
- Navn kan være opptil 100 tegn.
- Ikke legg personopplysninger i navnet.

## Oversikt {#reference}

| Du skriver | Gjør |
| --- | --- |
| `data-site-event="Navn"` | Teller et trykk, eller et sendt skjema, med dette navnet. |
| `data-site-lead` | Gjør hendelsen til et kundevink. |
| `data-site-event-view="Navn"` | Teller når siden med elementet vises. |
| `data-site-ignore` | Teller ikke dette, eller noe inni. |
| `data-site-meta-navn="verdi"` | Sender med en opplysning. Se [Meta](help:events/meta). |
