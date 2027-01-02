---
title: Følg de besøkende steg for steg med trakter
search: Trakter (funnels) i nettstatistikk. Se hvor de besøkende faller fra
summary: Sett opp stegene fram mot en henvendelse eller bestilling, og se hvor mange som går videre og hvor resten faller fra.
---
En trakt er en rekke steg du vil at de besøkende skal ta, for eksempel forsiden, prissiden og et trykk på telefonnummeret. Den viser hvor mange som kom til hvert steg, og hvor de andre stoppet. Andre verktøy kaller det gjerne «funnels».

![En trakt med tre steg ved siden av hverandre. Øverst står hvor mange som startet, hvor mange som kom gjennom og hvor flest falt fra. Under faller en grønn flate fra steg til steg.](image:funnel)

## Lag en trakt {#new-funnel}

1. Åpne **Trakter** i menyen, og trykk **Ny trakt**. Den aller første lager du med **Lag en trakt**.
2. Gi trakten et navn.
3. Velg hva som skjer i hvert steg, i den rekkefølgen du vil at det skal skje. Du kan ha fra to til åtte steg.
4. Trykk **Lagre trakten**.

![Skjemaet for en ny trakt, med navn og to steg.](image:funnel-new)

| Hva skjer? | Passer når |
| --- | --- |
| **Åpner en side** | Steget er en side på nettstedet. Skriv adressen, for eksempel `/priser`. Bruk `*` når flere sider skal gjelde, på samme måte som i [mål](help:events/goals). |
| **Gjør en handling** | Steget er et trykk på telefonnummer eller e-post, et sendt skjema, et av [målene dine](help:events/goals) eller en hendelse du har [merket i nettsiden](help:events/mark-your-own). |

Pilen flytter et steg opp, og krysset fjerner det.

> **Tips:** Begynn med få steg. En trakt med to eller tre steg er lettere å lese enn en med åtte, og flere steg betyr at færre kommer gjennom.

## Les trakten {#read-it}

Siden **Trakter** viser alle traktene dine med antall og endring fra perioden før. Trykk på en av dem for å se stegene.

![Lista over trakter, med stegene, hvor mange som startet, hvor mange som kom gjennom, andel og endring.](image:funnels)

Øverst står tre tall for hele trakten:

| Tall | Betyr |
| --- | --- |
| **Startet** | Besøk som tok det første steget. |
| **Kom gjennom** | Andelen av dem som startet, som tok alle stegene. Under står antallet. I lista heter det «Andel». |
| **Størst frafall** | Steget flest ikke kom fram til, og hvor mange det gjaldt. |

Størst frafall er ofte et godt sted å begynne, men det er også vanlig at mange stopper etter det første steget.

Under er hvert steg en kolonne. På en smal skjerm står stegene under hverandre. Den grønne flaten viser hvor stor andel av dem som startet, som fortsatt er med. Faller den bratt, er det mange som stopper der. Det siste steget er gult.

| Tall | Betyr |
| --- | --- |
| **Besøk** | Besøk som kom til dette steget. Under står hvor stor andel det er av dem som startet. |
| **Gikk videre** | Andelen av dem som også tok neste steg. |
| **Falt fra** | Besøk som kom hit, men ikke til neste steg. |

Det grå tallet er fra perioden du sammenligner med, og den grå linja viser hvordan trakten så ut da. Begge linjene begynner øverst, så du sammenligner andelene og ikke antallet. Endringen i en andel står i prosentpoeng: går den fra 4 til 5 prosent, er det ett poeng opp.

## Hva som teller som et steg {#what-counts}

- **Rekkefølgen må stemme.** Åpnet noen prissiden før forsiden, og aldri etter, teller det ikke som steg to.
- **Andre ting kan skje imellom.** Den som går fra forsiden til «Om oss» og så til prissiden, er fortsatt med.
- **Alt må skje i samme besøk.** Leste noen prisene på mandag og ringte på onsdag, ser vi det som to besøk, fordi vi ikke kjenner igjen folk fra dag til dag.
- **Hvert besøk teller én gang**, også når noen går fram og tilbake.

## Periode, sammenligning og filter {#period-and-filters}

Du velger [periode og sammenligning](help:dashboard/period-and-comparison) på samme måte som på dashbordet. Med **Filter** ser du trakten bare for noen av besøkene, for eksempel dem fra Google eller dem på mobil.

## Hvor langt tilbake tallene går {#history}

En ny trakt får tall fra de siste %days% dagene med en gang. Fra da av lagrer vi summen for hver dag, så historikken vokser og blir stående.

Det er to unntak:

- **Med et filter** ser du bare de siste %days% dagene, fordi vi trenger enkeltbesøkene for å filtrere.
- **Endrer du stegene**, teller vi på nytt fra de siste %days% dagene, og eldre tall forsvinner. Et nytt navn på trakten endrer ingenting.

Endrer du et mål som er et steg, telles de siste %days% dagene på nytt, mens eldre summer blir stående.

## Endre eller slett {#change-or-delete}

Åpne trakten og trykk på **Endre trakten**. Der kan du også slette den. Et mål som er et steg i en trakt, kan ikke slettes før du har tatt det ut av trakten.

Hvert nettsted kan ha 20 trakter. Bare de som styrer nettstedet, kan lage og endre dem. De du har gitt innsyn med egen innlogging, ser traktene og tallene.
