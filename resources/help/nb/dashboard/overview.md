---
title: Slik leser du dashbordet
summary: En rundtur fra topp til bunn: nøkkeltall, grafen med kundevink, vinket og tabellene under.
---
Dashbordet er bygget for å leses ovenfra og ned. Øverst står det viktigste: hvor mange kundevink nettsiden ga. Lenger ned kommer forklaringene.

![Dashbordet med menyen øverst, seks nøkkeltall, en graf og et vink under grafen.](image:dashboard "Alle tall i hjelpen er oppdiktede eksempler.")

## Øverst: nettsted og meny {#site-and-menu}

Ved siden av logoen står nettstedet du ser på, med navn og adresse i en egen ramme. Trykk på rammen for å bytte til et annet nettsted eller legge til et nytt. Ved siden av står hvor mange som er inne akkurat nå. Trykk på tallet for å åpne [kartet](help:dashboard/live).

Øverst til høyre står navnet ditt. Trykk på det for å finne **Konto**, **Firma**, **Hjelp**, lyst eller mørkt utseende og **Logg ut**.

Fanene under går til sju sider. De fem med tall står til venstre, og **Mandagsmail** og **Innstillinger** står helt til høyre:

- **Dashbord** er oversikten du ser nå.
- **Kundevink** viser hver enkelt henvendelse.
- **[Mål](help:events/goals)** viser hvor mange som gjør det du vil, og hvordan de kom dit.
- **[Trakter](help:events/funnels)** viser hvor mange som går fra steg til steg, og hvor resten faller fra.
- **[Økter](help:dashboard/sessions)** viser ett besøk per rad.
- **[Mandagsmail](help:weekly-report/how-it-works)** er rapporten og hvem som får den.
- **Innstillinger** har en egen meny til venstre, med sider for nettstedet, sporingskoden, hva som telles, søkeord fra Google, deling og offentlig statistikk.

## Verktøylinja {#toolbar}

| Knapp | Gjør |
| --- | --- |
| Pilene i ring | Henter tallene på nytt. |
| **Filter** | Viser bare besøk som passer, for eksempel bare dem fra Google. Se [Filtre og lagrede visninger](help:dashboard/filters-and-views). |
| **Del** | Går til delingsvalgene. Se [Del med en lenke](help:sharing/share-link). |
| **Lagrede visninger** | Henter fram en kombinasjon av periode og filter du har lagret. |
| Pil venstre og høyre | Blar én periode bakover eller framover. |
| Perioden | Velger tidsrom. Se [Periode og sammenligning](help:dashboard/period-and-comparison). |
| **Sammenlign** | Velger hva perioden måles mot. |

## Nøkkeltallene {#key-figures}

Seks tall oppsummerer perioden: **Kundevink**, **Besøkende**, **Sidevisninger**, **Besøk**, **Ga et vink** og **Tid på siden**. Under hvert tall står endringen og tallet fra perioden du sammenligner med.

Tallene er også knapper. Trykk på ett, og grafen under viser det tallet. Hva hvert av dem betyr, står i [Nøkkeltallene](help:dashboard/key-figures).

## Grafen {#chart}

![Grafen med en grønn kurve over besøkende, en grå linje for forrige periode, og gule prikker for hvert kundevink.](image:dashboard-chart)

Når **Kundevink** er valgt, viser grafen tre ting på én gang:

- Den grønne kurven er besøkende per dag.
- Den grå linja er perioden du sammenligner med.
- Hver prikk er ett kundevink, tegnet over dagen det skjedde. Er det mange på én dag, står antallet i prikken.

Slik ser du med ett blikk om flere besøk også ga flere henvendelser. Hold pekeren over en dag for å se tallene for den dagen.

Til høyre over grafen bytter du mellom linjer og søyler. Vi [husker valgene dine](help:dashboard/period-and-comparison#remembered) til neste gang.

## Vinket {#tip}

Under grafen kommer noen ganger et vink, for eksempel at en side har mange besøk, men ingen kundevink. Vinket følger faste regler og kommer bare når det er nok besøk til å si noe sikkert. Er det ingenting å si, står det ingenting.

## Tabellene {#tables}

![Seks kort med tabeller: sider, henvisere, kilder, kundevink, land og enheter. Hver rad har en kolonne for besøkende og en for kundevink.](image:dashboard-panels "Hver tabell har faner, og en egen kolonne for kundevink.")

Seks kort forklarer tallene over. Hvert kort har faner:

| Kort | Faner |
| --- | --- |
| [Sider](help:dashboard/pages) | Sider, Inngang, Utgang |
| [Henvisere](help:dashboard/sources-and-campaigns) | Henvisere, Kanal |
| [Kilder](help:dashboard/sources-and-campaigns#campaigns) | Kilder, Medier, Kampanjer |
| [Kundevink](help:events/what-is-a-lead) | Kundevink, Andre hendelser |
| [Land](help:dashboard/places-and-devices) | Land, Nettleserspråk |
| [Enhet](help:dashboard/places-and-devices#devices) | Enhet, Nettleser, System |

Streken under hver rad viser hvor stor raden er mot den største. Trykk på en rad for å bruke den som filter. Trykker du på et land, ser du i stedet [byene der](help:dashboard/places-and-devices#cities-and-countries).

### Se hele lista {#full-list}

Hvert kort viser de fem største radene. Trykk på ikonet med to piler øverst til høyre på kortet for å åpne hele lista. Den følger perioden og filtrene du har valgt.

![Hele lista over kundevink i et eget vindu. Én rad er åpnet og viser søyler for hver dag og for hvor på siden folk trykket.](image:dashboard-full-list "Pilen til høyre åpner raden.")

- **Søk:** Lange lister har et søkefelt øverst.
- **Sorter:** Trykk på en overskrift. Trykk én gang til for å snu rekkefølgen.
- **Åpne en rad:** Trykk på pilen til høyre. Øverst ser du søyler for hver time, dag eller uke, ut fra hvor lang perioden er. Hold pekeren over en søyle for å se tallet. Under står antall og andel for hver [metaopplysning](help:events/meta) som fulgte med akkurat den raden, for eksempel hvor mange som trykket i bunnen av siden. Meta finnes for de siste 90 dagene.
- **Filtrer:** Trykk på navnet for å se dashbordet bare for den raden. I lista over land åpner navnet raden, og filteret ligger under byene.

## Søkeord på Google {#search-terms}

Har du koblet til Google Search Console, viser et eget kort hva folk søkte etter da de fant deg. Se [Søkeord fra Google](help:dashboard/search-terms).

## Meta {#meta}

Nederst kommer ett kort for hver opplysning som følger med treffene, for eksempel hvor på siden folk trykket. Se [Meta](help:events/meta).

![Kort for meta nederst på dashbordet, med verdier og antall.](image:dashboard-meta)

## Lyst eller mørkt {#light-or-dark}

Trykk på navnet ditt øverst til høyre for å bytte mellom lyst og mørkt utseende. Valget gjelder bare deg.

![Dashbordet i mørkt utseende.](image:dashboard-dark)
