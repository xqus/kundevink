---
title: Besøkskoden, teknisk forklart
search: Telle besøkende uten cookies, teknisk: HMAC-SHA-256 og daglig salt
summary: Algoritmen, det tilfeldige tallet, hva som lagres og slettes, et regneeksempel og grensene. For utviklere og personvernombud.
---
**Kort fortalt:** Vi lager en kode av nettstedet, IP-adressen, nettleserens navn og et hemmelig, tilfeldig tall. Koden lagres, men ikke IP-adressen. Tallet er nytt hver dag, og slettes når dagen er over. Da kan ikke koden i dag kobles til koden i morgen.

Denne artikkelen går i detalj. En enklere forklaring står i [Telling uten informasjonskapsler](help:counting-visits/cookieless).

## Slik regnes koden ut {#algorithm}

```
melding  = nettsted + "|" + IP-adresse + "|" + user agent
resultat = HMAC-SHA-256(dagens tall, melding)
kode     = de første 32 tegnene av resultat
```

| Del | Hva det er |
| --- | --- |
| Nettsted | Det interne nummeret nettstedet har hos oss. Det er ikke ID-en i kodelinjen. |
| IP-adresse | Hele adressen, IPv4 eller IPv6, slik serveren ser den. |
| User agent | Hele teksten nettleseren oppgir om seg selv, med versjoner. |
| Dagens tall | Nøkkelen: 32 tilfeldige byte (256 biter) fra operativsystemets sikre generator, skrevet som 64 heksadesimale tegn. Ofte kalt et *salt*. |
| Koden | 32 heksadesimale tegn, altså 128 biter av resultatet. |

Alle nettstedene deler tallet for en dato. Det er nummeret på nettstedet som gjør at samme nettleser får ulik kode på to nettsteder.

Vi bruker ikke skjermstørrelse, skrifter, språk eller andre kjennetegn i koden.

## Et regneeksempel {#example}

Verdiene er oppdiktet, men regnestykket er ekte. Nettstedet har nummer 42, og tallet for mandag er dette:

```
5d0c7e91b3a84f26c8e1907d4ab35f628e17d09c43fb6a25719ce8340bd2f6a1
```

En besøkende med iPhone har IP-adressen `203.0.113.77`. Du kan regne ut koden selv i PHP:

```php
$salt = '5d0c7e91b3a84f26c8e1907d4ab35f628e17d09c43fb6a25719ce8340bd2f6a1';
$agent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1';

echo substr(hash_hmac('sha256', '42|203.0.113.77|'.$agent, $salt), 0, 32);
// 16030d78db48c2aece513b31f4856a12
```

Endres én ting, blir hele koden en annen:

| Hva som er endret | Koden |
| --- | --- |
| Ingenting, samme dag | `16030d78db48c2aece513b31f4856a12` |
| Et annet nett, `198.51.100.20` | `3bdcd14c1bf6b8517d9fe93b5db78c2b` |
| En annen nettleser, Chrome på PC | `a6a21cf43d6ea4173e923a5e825617c2` |
| Et annet nettsted, nummer 43 | `7d050c9220e39a0e2436df9ccc6169e0` |
| Dagen etter, med nytt tall | `abf4b1c05c77b97a201b71a4e8f4166b` |

## Veien til IP-adressen {#ip-address}

1. Nettleseren sender treffet kryptert (HTTPS) rett til serveren vår i Norge. Det går ikke gjennom et CDN eller en annen mellomtjeneste.
2. Webserveren gir treffet videre til %name%. Den fører ingen logg.
3. %name% bruker IP-adressen til to ting, i minnet: å regne ut koden, og å slå opp by og land i en liste på samme server.
4. Resultatet lagres uten IP-adressen og uten den fulle user agent-teksten. Når treffet er besvart, er begge borte.

Stedet er navnet på byen og landet. Til kartet husker vi i tillegg hvor byen ligger, avrundet til én desimal, men én gang per by og ikke per besøk. Se [Hvor nøyaktig er sted?](help:counting-visits/location-accuracy).

## Hvor lenge tallet og koden finnes {#lifetime}

![IP-adressen finnes bare i øyeblikket treffet kommer inn. Dagens tall finnes til dagen er over, og deretter i sikkerhetskopier. Koden og besøket lagres i databasen i %days% dager.](drawing:visitor-code-lifetime)

- **Tallet lages** når dagens første treff kommer inn, og lagres i databasen.
- **Tallet slettes** fra databasen når dagen er over i alle tidssonene der det finnes nettsteder. En jobb sjekker det sju minutter over hver hele time. Er alle nettstedene i Norge, skjer det 00.07. Finnes det et nettsted lenger vest, skjer det senere.
- **Koden lagres** sammen med besøket i %days% dager. Det samme gjelder et treff som ikke kunne behandles på grunn av en feil.
- **Koden er også med i en teller mot misbruk**, som stopper mer enn 240 treff i minuttet. Utløpte tellere slettes hver time.
- **Sikkerhetskopiene** av serveren lagres i 30 dager. Det som er slettet i databasen, også tallet, kan fortsatt ligge der.

Resten av det vi lagrer om et besøk, står i [Hva vi leser og lagrer](help:privacy/what-we-collect#what-we-store).

## Besøkende og besøk {#visitor-and-visit}

Koden skiller *besøkende*. Antall besøkende er antall ulike koder på nettstedet den dagen.

*Besøk* skilles med tiden. Har den samme koden vært stille i mer enn 30 minutter, begynner neste sidevisning et nytt besøk. To unntak er verdt å kjenne til:

- Et klikk begynner ikke et nytt besøk, selv om siden har ligget åpen lenge. Da beholder kundevinket kilden det kom fra.
- Kodelinjen melder fra når en side skjules eller lukkes. Leser noen én side i 40 minutter og går rett videre til neste, er det derfor fortsatt samme besøk.

Dagen følger tidssonen til nettstedet. Den som er innom både før og etter midnatt, får ny kode, og telles som to besøkende og to besøk.

## Når koden teller feil {#limits}

| Situasjon | Følge |
| --- | --- |
| Flere bak samme nett, med helt lik user agent | Telles som én. Det kan skje på kontorer, skoler og mobilnett der mange deler IP-adresse. |
| Noen bytter fra wifi til mobilnett, eller slår på VPN | Telles som to. |
| Nettet gir enheten en ny IP-adresse i løpet av dagen | Telles som to. Det kan særlig skje med IPv6. |
| Noen bruker to nettlesere eller to enheter | Telles som to. |
| Nettleseren oppdateres i løpet av dagen | Telles som to hvis user agent-teksten endres. |
| Noen kommer tilbake en annen dag | Telles på nytt. Tallet for en uke er summen av dagene. |

Derfor kan vi ikke si hvor mange ulike mennesker som var innom i en uke eller en måned. Se [Besøkende, besøk og sidevisninger](help:counting-visits/visitors-visits-page-views#why-per-day).

## Kan koden føres tilbake? {#can-it-be-reversed}

Ikke ved å regne baklengs. Men den som har dagens tall, kan prøve seg fram: regne ut koden for en IP-adresse og en user agent, og se om den passer. Det finnes bare rundt 4,3 milliarder IPv4-adresser, så det er fort gjort for en datamaskin. Det er tallet som beskytter koden, ikke algoritmen alene.

| | Kan en kjent IP-adresse prøves mot koden? |
| --- | --- |
| Mens dagen varer | Ja, av den som har tilgang til databasen. |
| Når tallet er slettet fra databasen | Bare av den som kan hente tallet fra en kopi. |
| Når kopiene også er borte | Nei. Da måtte 256 tilfeldige biter gjettes. |

Så lenge tallet finnes, er koden derfor *pseudonym*, ikke anonym. Pseudonyme opplysninger er fortsatt personopplysninger etter GDPR, som er tatt inn i [personopplysningsloven](https://lovdata.no/lov/2018-06-15-38).

Vi lover heller ikke at et besøk er anonymt når tallet er borte. Besøket har tidspunkt, sider, by og type enhet. Den som vet fra før at noen var innom på et bestemt tidspunkt, kan kjenne igjen besøket.

> **Merk:** Dette forklarer teknikken, og er ikke en juridisk vurdering. Hva den betyr for samtykke, og hva vi ikke kan love, står i [Samtykke](help:privacy/consent#our-own-statistics).
