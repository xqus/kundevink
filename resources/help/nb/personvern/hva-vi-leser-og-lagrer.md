---
title: Hva vi leser og lagrer
search: Hva %navn% leser og lagrer om besøkende
summary: En fullstendig liste over hva kodelinjen sender, hva serveren gjør med det, og hva som aldri blir lagret.
---
Denne siden er skrevet for at du skal kunne kontrollere oss. Alt som står her, kan du se selv i [utviklerverktøyet i nettleseren](hjelp:kom-i-gang/sjekk-at-det-virker#se-selv-hva-som-sendes).

## Det kodelinjen sender

| Felt | Innhold | Eksempel |
| --- | --- | --- |
| `site` | Koden til nettstedet | `abc123def456` |
| `type` | Hva slags treff: `view`, `event` eller `time` | `view` |
| `url` | Adressen til siden, uten det som står etter spørsmålstegnet. Unntaket er de tre UTM-merkelappene. | `https://eksempel.no/priser` |
| `referrer` | Domenet besøket kom fra. Aldri hele adressen. | `https://www.google.com` |
| `title` | Tittelen på siden | `Priser` |
| `name` | Navnet på hendelsen | `phone` eller `Bestilte befaring` |
| `lead` | Om hendelsen er et kundevink | `true` |
| `meta` | Opplysninger om siden eller elementet. Se [Meta](hjelp:kundevink/meta). | `{ "placement": "footer" }` |
| `seconds` | Hvor lenge siden var synlig | `42` |

Koden leser ikke skjermstørrelse, skrifter, tillegg, batteri eller andre kjennetegn som brukes til fingeravtrykk.

## Det nettleseren sender av seg selv

Alle forespørsler på nettet har med noen opplysninger, også vår:

- **IP-adressen**, fordi svaret må vite hvor det skal.
- **Nettleserens navn** (*user agent*).
- **Språket** nettleseren står på.

## Det serveren gjør

![Fire steg: nettsiden din, kodelinjen som sender et treff, serveren som teller og kaster IP-adressen, og dashbordet.](tegning:flyt)

1. Sjekker at adressen hører til nettstedet. Ellers avvises treffet.
2. Avviser kjente roboter.
3. Slår opp omtrentlig by og land fra IP-adressen, i en liste på vår egen server.
4. Lager [dagens kode](hjelp:telling/uten-informasjonskapsler) av IP-adressen og nettleserens navn.
5. Forenkler nettleserens navn til type enhet, nettleser og system, uten versjoner.
6. Lagrer resultatet. IP-adressen og det fulle nettlesernavnet er da borte.

## Det vi lagrer om et besøk

- dagens kode, som ikke kan føres tilbake til en person eller en adresse
- når besøket begynte, og hvor lenge nettsiden var synlig
- sidene som ble åpnet, med tittel
- henviser, kanal og kampanjemerking
- type enhet, nettleser og system
- omtrentlig by, land og språk
- hendelser og kundevink, med navn og meta

## Det vi aldri lagrer

- **IP-adressen.**
- **Det fulle navnet på nettleseren.**
- **Det som skrives i skjemaer.** Koden leser det aldri. Det eneste vi tar fra et skjema, er teksten på send-knappen.
- **Informasjonskapsler**, eller noe annet i nettleseren til den besøkende.
- **Søkeord, koder og annet i adressen** etter spørsmålstegnet, bortsett fra UTM-merkelappene.
- **Selve klikk-koden fra annonser**, som `gclid`. Vi merker bare at besøket kom fra en annonse.
- **Meta-verdier som ligner e-postadresser eller telefonnumre.** De blir kastet.

## Søkeord fra Google

Dette gjelder bare når eieren av nettsiden har koblet til [Google Search Console](hjelp:dashbordet/sokeord). Da henter vi ferdige summer fra Google: søkeord, klikk, visninger og plassering per dag. De sier ikke hvem som søkte, og knyttes aldri til et besøk.

Vi sender ingenting om de besøkende til Google. Vi lagrer e-postadressen til Google-kontoen som er koblet til, og en kryptert nøkkel som bare gir lov til å lese.

## Hvor lenge

| Data | Lagres |
| --- | --- |
| Enkeltbesøk, hendelser og kundevink | %dager% dager |
| Dagens tilfeldige tall | Til døgnet er over |
| Summer per dag | Til nettstedet slettes |
| Søkeord og nøkkelen fra Google | Til Google kobles fra, eller nettstedet slettes |

Summene per dag er rene tall, som «42 besøkende fra Google denne dagen». De inneholder ingen enkeltbesøk.

## Hvem som får se dataene

Du, og dem du gir tilgang. Vi selger ikke data, deler ikke med annonsenettverk, og bruker ikke tallene dine til noe annet enn å vise dem til deg.

## Hvor det ligger

Se [Hvor dataene ligger](hjelp:personvern/hvor-dataene-ligger).
