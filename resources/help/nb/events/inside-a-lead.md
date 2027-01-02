---
title: Inne i et kundevink
summary: Åpne et kundevink for å se besøket som førte til det, hvor på siden det skjedde, og fordelingen for alle av samme type.
---
Trykk på en rad i lista **Kundevink** for å åpne den.

![Et kundevink av typen Trykket på telefonnummer. Til venstre når, hvor og hvor besøket kom fra. Til høyre fordelingen per plassering på siden.](image:lead-details)

## Til venstre: dette ene kundevinket {#this-lead}

| Felt | Viser |
| --- | --- |
| **Når** | Dag og klokkeslett, i nettstedets tidssone. |
| **På siden** | Siden det skjedde på. Trykk på pilen for å åpne den i en ny fane. |
| **Hvor på siden** | Delen av siden, for eksempel Bunn eller Topp › Meny. |
| **Knapp** | Teksten på knappen, når det var et skjema. |
| Egne opplysninger | Det du har lagt ved som [meta](help:events/meta). |
| **Økt** | Lenke til [økten](help:dashboard/sessions#inside-a-session) det skjedde i. |
| **Kom fra** | Henviser og kanal. |
| **Enhet** | Type enhet, nettleser og system. |
| **Omtrentlig sted** | By og land. |

### Besøket {#visit}

Under står hele besøket, steg for steg: hvilke sider som ble åpnet, og når kundevinket kom. Ikonene er de samme som i [økten](help:dashboard/sessions#inside-a-session). Slik ser du hva de leste før de tok kontakt. Ved hvert trykk står det hvor på siden det var, og du kan åpne de andre kundevinkene i samme besøk.

## Til høyre: alle av samme type {#all-of-the-same-type}

Høyre side teller opp alle kundevink av samme type i perioden, fordelt på hver opplysning. Andre typer fra samme besøk er ikke med her.

### Hvor på siden {#where-on-the-page}

Viser hvor mange som trykket i toppen, i menyen, i hovedinnholdet og i bunnen. Det svarer på et spørsmål mange lurer på: **blir telefonnummeret i toppen faktisk brukt, eller blar folk til bunnen?**

Delene heter slik:

| Vi viser | Betyr | I koden |
| --- | --- | --- |
| Topp | Toppfeltet på siden | `<header>` |
| Meny | En meny | `<nav>` |
| Hovedinnhold | Selve innholdet | `<main>` |
| Sidefelt | Et felt ved siden av innholdet | `<aside>` |
| Bunn | Bunnfeltet | `<footer>` |
| Dialog | Et vindu som ligger over siden | `<dialog>` |

«Topp › Meny» betyr en meny som ligger i toppfeltet.

> **Merk:** Plasseringen leses fra hvordan nettsiden er bygget. Er alt laget med `<div>` uten de vanlige elementene, står feltet tomt. Be den som lager nettsiden om å bruke `<header>`, `<nav>`, `<main>` og `<footer>`. Det er også bra for skjermlesere og søkemotorer.

### Knapp {#button}

For skjemaer ser du hvor mange som brukte hver knapp, etter teksten på den.

### Dine egne opplysninger {#your-own-meta}

Hver opplysning du sender med, får sin egen tabell.

## Slik telles det {#how-it-is-counted}

Fordelingen teller det første trykket i hvert besøk. Trykker noen både i toppen og i bunnen i samme besøk, er det bare det første som er med.

Perioden bytter du nederst til høyre.

## Hvor lenge {#how-long}

Enkeltkundevink kan åpnes i %days% dager. Etter det er bare summene igjen.
