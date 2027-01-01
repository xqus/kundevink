---
title: Merk egne kundevink og hendelser
summary: Tell trykk på hvilken som helst knapp eller lenke ved å legge til ett ord i nettsiden.
---
Alt som kan trykkes på, kan telles. Du legger til `data-site-event` med navnet du vil se i statistikken. Navnet velger du fritt.

![Innstillinger viser eksempler på hvordan du merker lenker, skjemaer og takkesider.](bilde:innstillinger-tell "De samme eksemplene står under Innstillinger, klare til å kopieres.")

## Kundevink eller annen hendelse?

- Med `data-site-lead` telles det som et **kundevink**.
- Uten havner det under **Andre hendelser**.

Du kan ombestemme deg senere under [Innstillinger](hjelp:kundevink/velg-hva-som-teller), uten å endre nettsiden.

## En lenke eller knapp

```html
<a href="/befaring" data-site-event="Bestilte befaring" data-site-lead>Bestill befaring</a>
```

```html
<button data-site-event="Åpnet chatten" data-site-lead>Chat med oss</button>
```

Merkingen kan også stå på noe rundt det som trykkes på. Da gjelder den alt inni.

## Et skjema med eget navn

```html
<form data-site-event="Ba om pristilbud" data-site-lead>
```

Skjemaet telles da som «Ba om pristilbud» i stedet for «Sendte skjema». Du kan også merke selve send-knappen, hvis ett skjema har flere knapper som betyr ulike ting.

## En takkeside

Noen ganger kan vi ikke se selve handlingen, for eksempel når skjemaet ligger i en ramme fra et annet nettsted, eller når betalingen skjer hos en betalingstjeneste. Da teller du i stedet at takkesiden ble vist:

```html
<div data-site-event-view="Fullførte bestilling" data-site-lead></div>
```

Legg linjen hvor som helst på siden kunden kommer til etterpå. Hendelsen telles idet siden åpnes.

> **Merk:** Pass på at takkesiden bare kan nås etter at handlingen er gjort. Lenker du til den fra menyen, teller du feil.

## Noe som ikke er en henvendelse

```html
<a href="/prisliste.pdf" data-site-event="Lastet ned prisliste">Prisliste</a>
```

Uten `data-site-lead` telles det under «Andre hendelser».

## Noe som ikke skal telles

```html
<a href="tel:22334455" data-site-ignore>Vakttelefon for ansatte</a>
```

## Gode navn

- Skriv hva den besøkende *gjorde*: «Bestilte befaring», ikke «Befaringsknapp».
- Bruk samme navn på knapper som gjør det samme. Da telles de sammen, og [plasseringen](hjelp:kundevink/inne-i-et-kundevink) viser hvilken som ble brukt.
- Navn kan være opptil 100 tegn.
- Ikke legg personopplysninger i navnet.

## Oversikt

| Du skriver | Gjør |
| --- | --- |
| `data-site-event="Navn"` | Teller et trykk, eller et sendt skjema, med dette navnet. |
| `data-site-lead` | Gjør hendelsen til et kundevink. |
| `data-site-event-view="Navn"` | Teller når siden med elementet vises. |
| `data-site-ignore` | Teller ikke dette, eller noe inni. |
| `data-site-meta-navn="verdi"` | Sender med en opplysning. Se [Meta](hjelp:kundevink/meta). |
