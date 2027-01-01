---
title: Henvisere og kampanjemerking
search: Henvisere og UTM-merking: se hvor besøkene kommer fra
summary: Hvordan et verktøy vet hvor et besøk kom fra, hvorfor så mye havner under Direkte, og hvordan du merker lenkene dine med UTM.
---
## Henviseren {#referrer}

Når du trykker på en lenke, forteller nettleseren den nye siden hvor du kom fra. Det kalles henviseren (*referrer*).

I dag sender nettlesere vanligvis bare domenet, som `https://www.google.com`, og ikke hele adressen. Derfor ser ingen statistikkverktøy på besøket hva som ble søkt etter. Google viser søkeordene samlet til eieren av nettsiden, og [dem kan du hente inn](help:dashboard/search-terms).

Vi beholder bare domenet, og viser det som et navn. Kommer besøket fra en annen side på ditt eget nettsted, regnes det ikke som en henviser.

## Når henviseren mangler {#missing-referrer}

Da havner besøket under **Direkte**. Det skjer når noen:

- skriver inn adressen, eller bruker et bokmerke
- trykker på en lenke i en SMS, i en e-post lest i et e-postprogram, eller i en app
- skanner en QR-kode
- kommer fra en side som har bedt nettleseren om å skjule henviseren
- bruker en nettleser eller et tillegg som fjerner den

Direkte er altså en blanding av trofaste kunder og alt vi ikke kan vite. Løsningen er å merke lenkene du selv deler.

## Merk lenkene dine med UTM {#utm}

UTM er merkelapper du legger bakerst i en lenke. De forteller hvor lenken ble delt.

```text
https://eksempel-rorlegger.no/tilbud?utm_source=nyhetsbrev&utm_medium=epost&utm_campaign=varsjekk
```

| Merkelapp | Svarer på | Eksempler | Vises som |
| --- | --- | --- | --- |
| `utm_source` | Hvor ble lenken delt? | `facebook`, `nyhetsbrev`, `gulesider` | Kilde |
| `utm_medium` | Hva slags deling? | `annonse`, `epost`, `sosial`, `qr` | Medium |
| `utm_campaign` | Hvilken kampanje? | `hostkampanje`, `varsjekk` | Kampanje |

Bare disse tre leses. Alt annet etter spørsmålstegnet i adressen blir aldri sendt til oss.

### Slik skriver du en merket lenke {#how-to-write-a-tagged-link}

1. Start med adressen til siden.
2. Legg til `?` og den første merkelappen.
3. Legg til `&` før hver neste.
4. Bruk små bokstaver og bindestrek. Ikke mellomrom, ikke æ, ø og å.

### Hvor det lønner seg {#where-it-pays-off}

| Sted | Forslag |
| --- | --- |
| Nyhetsbrev | `utm_source=nyhetsbrev&utm_medium=epost` |
| Signaturen i e-posten din | `utm_source=signatur&utm_medium=epost` |
| Betalte annonser | `utm_source=facebook&utm_medium=annonse&utm_campaign=navn` |
| QR-kode på bilen eller brosjyren | `utm_source=bil&utm_medium=qr` |
| Profilen din i en katalog | `utm_source=gulesider&utm_medium=katalog` |
| SMS til kunder | `utm_source=sms&utm_medium=sms` |

### Vanlige feil {#common-mistakes}

- **Ulik skrivemåte.** `Facebook`, `facebook` og `fb` blir tre ulike kilder. Velg én.
- **Merking av lenker på eget nettsted.** Da overskrives den egentlige kilden. Merk bare lenker som deles *utenfor* nettsiden.
- **Personopplysninger i merkelappene.** Ikke skriv navn eller e-postadresser der.

## Hva mediet gjør med kanalen {#medium-and-channel}

Noen medier flytter besøket til en bestemt [kanal](help:dashboard/sources-and-campaigns#channel):

| `utm_medium` | Kanal |
| --- | --- |
| `cpc`, `ppc`, `cpm`, `paid…`, `annonse`, `display` | Annonser |
| `email`, `epost`, `e-post`, `newsletter`, `nyhetsbrev` | E-post |
| `social`, `sosial…` | Sosiale medier |

## Annonseklikk uten merking {#untagged-ad-clicks}

Google Ads og Microsoft Ads legger sin egen kode på lenken, som `gclid`. Vi sender aldri selve koden videre. Vi merker bare at besøket kom fra en annonse, så det havner under Annonser.
