---
title: Lag mål og se veien dit
search: Mål og konverteringer i nettstatistikk. Se hvordan de besøkende kom dit
summary: Bestem selv hva som er et mål på nettsiden, for eksempel takkesiden etter en bestilling, og se hvilke sider og kilder som førte fram.
---
Et mål er noe du vil at de besøkende skal gjøre. Når noen når det, telles det som et kundevink, også i grafen og i mandagsmailen. Andre verktøy kaller det gjerne «conversion goals» eller konverteringer.

Trykk på telefonnummer og e-post, og skjemaer som sendes, er mål fra starten av. Resten lager du selv.

## Lista over mål {#list}

Øverst på siden **Kundevink** står alle målene dine, med antall, endring fra perioden før, og hvor stor andel av besøkene som nådde målet.

![Lista over mål, med hva som skal til, antall kundevink, endring og andel av besøkene.](image:goals)

## Lag et nytt mål {#new-goal}

Trykk på **Nytt mål** på siden **Kundevink**, og velg når målet er nådd.

![Skjemaet for et nytt mål, med valget mellom en side og en hendelse, adressen til siden og navnet på målet.](image:goal-new)

### Noen åpner en bestemt side {#page}

Passer når handlingen ender på en egen side, som en takkeside eller en kvittering. Du trenger ikke endre nettsiden.

1. Skriv adressen til siden, for eksempel `/takk`. Du kan også lime inn hele adressen fra nettleseren.
2. Gi målet et navn som sier hva den besøkende gjorde, for eksempel «Bestilte befaring».

Bruk `*` når målet gjelder flere sider:

| Du skriver | Gjelder |
| --- | --- |
| `/takk` | Bare denne siden. |
| `/bestilling/*` | Alle sidene under `/bestilling`, men ikke `/bestilling` selv. |
| `*kvittering*` | Alle sider med «kvittering» i adressen. |

Det som står etter `?` i en adresse, lagrer vi ikke. Det kan derfor ikke brukes i et mål. Store og små bokstaver regnes som like.

> **Merk:** Velg en side som bare kan nås etter at handlingen er gjort. Lenker du til den fra menyen, teller du feil.

### Nettsiden melder fra om en hendelse {#event}

Passer for knapper og annet som ikke åpner en ny side. Velg en hendelse vi har sett før, eller skriv navnet slik det står i koden. Hendelsen må være [merket i nettsiden](help:events/mark-your-own) eller [sendt fra JavaScript](help:events/javascript).

## Gamle besøk telles med {#old-visits}

Et nytt mål gjelder også de siste %days% dagene, så du ser tall med en gang. Det samme gjelder når du endrer et mål. Eldre tall blir stående slik de var, fordi vi da bare har summene igjen. Vil du følge flere steg etter hverandre, lager du en [trakt](help:events/funnels).

## Se hvordan de kom dit {#the-way-there}

Trykk på et mål for å åpne siden om det.

![Siden om et mål, med antall, andel av besøkene, de vanligste veiene, hvor de besøkende kom fra og de siste som nådde målet.](image:goal)

| Del | Svarer på |
| --- | --- |
| **Veiene til målet** | Hvilke sider åpnet de, i hvilken rekkefølge? De vanligste veiene står først. Lange veier er kortet ned med «…». |
| **Hvor de kom fra** | Hvilke henvisere, kanaler, kampanjer og første sider ga flest? |
| **Siste side før målet** | Hvilken side fikk dem til å gjøre det? For hendelser står siden det skjedde på. |
| **Hvem som når målet** | Hvilke enheter, byer og land? |
| **Siste som nådde målet** | De ti siste, ett besøk per rad. Trykk på en rad for å se [hele besøket](help:events/inside-a-lead). |

**Av besøkene** er andelen av alle besøk fra samme kilde som nådde målet. Ga Google 200 besøk og 10 av dem nådde målet, står det 5 %. Slik ser du om en liten kilde er bedre enn en stor. Er det få besøk bak, hopper andelen mye.

«Vanligvis» er midten av tallene: halvparten brukte kortere tid, og halvparten lengre.

## Det vi ikke kan se {#limits}

- Veien gjelder det ene besøket. Leste noen om deg på mandag og bestilte på onsdag, ser vi bare onsdagen, fordi vi ikke kjenner igjen folk fra dag til dag.
- Veien finnes i %days% dager. Etter det er bare antallet igjen.

## Unngå at det samme telles to ganger {#counted-twice}

Sender noen et skjema og kommer til en takkeside, og takkesiden er et mål, blir det to kundevink: «Sendte skjema» og målet ditt. Da kan du gjøre ett av to:

- La være å lage målet, og bruk «Sendte skjema».
- Behold målet, og gjør «Sendte skjema» til en annen hendelse under [Innstillinger](help:events/choose-what-counts). Det gjelder da alle skjemaene på nettstedet.

## Endre eller slett {#change-or-delete}

Åpne målet og trykk på **Endre målet**. For en side kan du endre adressen og navnet, eller slette målet. Sletter du det, forsvinner kundevinkene fra de siste %days% dagene, mens eldre summer blir stående. Er målet et steg i en [trakt](help:events/funnels), må du ta det ut av trakten først. En hendelse styrer du under [Innstillinger](help:events/choose-what-counts).

Bare de som eier nettstedet, kan lage og endre mål. De du har gitt innsyn, ser målene og tallene.
