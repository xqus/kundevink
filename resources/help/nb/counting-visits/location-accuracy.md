---
title: Hvor nøyaktig er sted?
search: Hvor nøyaktig er sted fra IP-adresse?
summary: By og land slås opp fra IP-adressen. Det treffer godt på land, og ofte dårlig på by.
---
## Slik finner vi stedet {#how-we-find-the-place}

Hver IP-adresse tilhører en nettleverandør, og det finnes åpne lister over hvor i verden leverandørene bruker adressene sine. Vi slår opp adressen i en slik liste i det øyeblikket treffet kommer inn. Lista ligger på vår egen server, så adressen sendes ikke til noen andre.

Vi lagrer **by og land**. Adressen kastes.

Stedsdataene kommer fra [DB-IP](https://db-ip.com), og oppdateres hver måned.

## Hvor godt det treffer {#how-accurate}

| | Treffer |
| --- | --- |
| **Land** | Nesten alltid riktig. |
| **By, fast bredbånd** | Ofte riktig, eller nabobyen. |
| **By, mobilnett** | Ofte feil. Mobilnett samler trafikken noen få steder i landet. |
| **Bedriftsnett og VPN** | Viser hvor bedriften eller VPN-tjenesten har utstyret sitt. |

Et eksempel fra våre egne tester: en besøkende i Bergen ble plassert i Sandnes. Det er vanlig, og det er ikke en feil vi kan rette.

## Slik bør du lese byene {#how-to-read-cities}

- Se på **hovedtrekkene**: kommer de fleste fra landsdelen din?
- Ikke tell kunder per by eller bydel.
- En by du ikke kjenner igjen, er oftest stedet der en nettleverandør har utstyr.
- **Ukjent** betyr at adressen ikke sto i lista.

## Hvorfor ikke mer nøyaktig? {#why-not-more-precise}

Nettlesere kan gi et nøyaktig sted, men bare etter å ha spurt brukeren om lov. Det spør vi aldri om. Omtrentlig by er nok til statistikk, og vi vil ikke vite mer.

Stedet er også grunnen til at IP-adressen i det hele tatt brukes til noe annet enn dagens kode. Mer om det i [Hva vi leser og lagrer](help:privacy/what-we-collect).

## For deg som besøkende {#for-visitors}

Vil du ikke at nettsider skal se omtrent hvor du er, kan en VPN skjule det. Se [Blokkering og VPN](help:protect-yourself/blocking-and-vpn).
