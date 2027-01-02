---
title: Administrer kundenes nettsteder
summary: Legg til en kunde, finn fram blant mange nettsteder, endre navn og adresse, og rydd opp når en kunde slutter.
---
Hver kunde er ett nettsted på kontoen, med sin egen kodelinje, sine egne tall, mottakere og tilganger. Det er ingen grense for hvor mange dere kan ha.

## Legg til en kunde {#add-a-client}

![Skjemaet for å legge til et nettsted, med navn, nettadresse, tidssone og valg om mandagsmailen.](image:agency-new-site)

1. Trykk **Legg til nettsted** på siden **Nettstedene dine**.
2. Skriv **navnet på kunden**, slik kunden selv skriver det. Det står øverst i dashbordet og i mandagsmailen.
3. Skriv **nettadressen**, for eksempel `eksempel.no`. Underdomener telles med, og `www` foran spiller ingen rolle.
4. Velg **tidssone**: byen som er nærmest dem nettstedet er for. Den bestemmer når en dag begynner, og når mandagsmailen kommer.
5. Kryss av for **Send mandagsmailen til meg** hvis du vil ha rapporten for denne kunden selv.
6. Trykk **Legg til og hent sporingskode**.

Nå får du kodelinjen for kunden. Lim den inn på nettsiden. Se [Legg inn sporingskoden](help:getting-started/install), eller [WordPress, Wix, Squarespace og andre](help:getting-started/site-builders).

> **Merk:** Hver kunde har sin egen kodelinje. Kopierer du koden fra én kunde til en annen, havner besøkene hos feil kunde, eller de blir avvist.

Skjemaet husker hva du valgte sist. Kunden får ingenting før dere legger dem til som mottaker. Se [Gi kunden tilgang](help:agencies/client-access).

## Finn fram {#find-a-site}

Har dere flere enn fem nettsteder, får siden et søkefelt og et valg for sortering.

- **Finn nettsted** filtrerer kortene mens du skriver, på navn og adresse.
- **Sorter etter** har fire valg: **Flest kundevink**, **Flest besøkende**, **Størst nedgang først** og **Navn**.

Inne i et dashbord bytter du kunde ved å trykke på rammen med navnet på nettstedet øverst.

## Se at sporingen virker {#check-tracking}

Kortet til hver kunde viser statusen til sporingen:

| Status | Betyr | Gjør dette |
| --- | --- | --- |
| **Virker** | Det kommer besøk. | Ingenting. |
| **Hent sporingskode** | Vi har aldri sett et besøk. | Koden er ikke lagt inn, eller den er lagt inn feil. Se [Ingen besøk i dashbordet](help:troubleshooting/no-visits). |
| **Ingen besøk på 3 dager** | Det kom besøk før, men ikke nå. | Koden har ofte falt ut etter en oppdatering eller et nytt tema. Sjekk nettsiden. |

## Endre navn, adresse eller tidssone {#change-name-address-time-zone}

![Siden Nettstedet under Innstillinger, med navn, nettadresse og tidssone.](image:agency-site)

1. Åpne kundens dashbord, og gå til **Innstillinger**.
2. Siden **Nettstedet** er åpen. Endre det som skal endres, og trykk **Lagre endringer**.

Bytter kunden domene, endrer du nettadressen her. Tallene blir med, og kodelinjen er den samme.

## Når en kunde slutter {#when-a-client-leaves}

Avtal først med kunden hva som skal skje med tallene. Så har dere to valg:

**Behold nettstedet en stund.** Fjern kodelinjen fra nettsiden, fjern mottakerne og fjern kundens tilgang. Tallene blir liggende, og enkeltbesøk slettes av seg selv etter %days% dager.

**Slett nettstedet.** Under **Innstillinger**, nederst på siden **Nettstedet**, ligger **Slett nettstedet**. Du må skrive nettadressen for å bekrefte.

> **Merk:** Sletting kan ikke angres. Alle tall, mottakere og tilganger for nettstedet slettes for godt. Sikkerhetskopiene slettes i løpet av 30 dager.

Husk å fjerne kodelinjen fra nettsiden uansett.

## Det som ikke går ennå {#not-possible-yet}

- **Flytte et nettsted til en annen konto.** Vil kunden ta over selv, eller bytter kunden byrå, må nettstedet legges til på nytt på den nye kontoen. Tallene blir ikke med.
- **Gruppere eller merke nettsteder**, for eksempel etter kundeansvarlig.
- **Hente ut tallene for alle kundene samlet**, utover summen øverst på siden **Nettstedene dine**.
