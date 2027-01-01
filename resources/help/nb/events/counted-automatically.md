---
title: Dette telles av seg selv
summary: Telefonnummer, e-post og skjemaer telles uten at du gjør noe, så lenge de er laget på vanlig vis.
---
Med kodelinjen på plass telles tre ting automatisk.

## Trykk på telefonnummer {#phone-clicks}

Alle lenker som begynner med `tel:`, telles.

```html
<a href="tel:+4755123456">55 12 34 56</a>
```

Står nummeret bare som tekst, er det ingenting å trykke på, og ingenting å telle. På mobil gjør noen nettlesere nummer om til lenker selv, men de trykkene ser vi ikke. Gjør nummeret til en lenke, så virker det for alle, og for oss.

## Trykk på e-post {#email-clicks}

Alle lenker som begynner med `mailto:`, telles.

```html
<a href="mailto:post@eksempel-rorlegger.no">post@eksempel-rorlegger.no</a>
```

## Sendte skjemaer {#forms}

Når et skjema sendes inn, telles det som «Sendte skjema».

Vi holder noen skjemaer utenfor, fordi de ikke er henvendelser:

- søkefelt
- innlogging og registrering med passord
- handlekurv
- kommentarfelt på blogger

Vi leser **aldri** det som er skrevet i feltene. Det eneste vi tar med fra skjemaet, er teksten på knappen som sendte det, for eksempel «Send forespørsel». Se [Meta](help:events/meta#automatic).

### Skjemaer som må få hjelp {#forms-that-need-help}

| Skjema | Hva som skjer |
| --- | --- |
| Vanlige skjemaer | Telles når de sendes. |
| Contact Form 7 (WordPress) | Telles når meldingen faktisk er sendt, ikke når noen trykker på knappen med feil i feltene. |
| Skjemaer som sendes med egen kode uten å «sende» skjemaet | Telles ikke av seg selv. [Tell det fra JavaScript](help:events/javascript). |
| Skjemaer i en ramme fra et annet nettsted, som HubSpot, Typeform eller Google Forms | Vi kan ikke se inn i rammen. Bruk en [takkeside](help:events/mark-your-own#thank-you-page). |

## Hvor på siden det skjedde {#where-on-the-page}

For hvert kundevink ser vi også hvilken del av siden det skjedde i: toppen, menyen, hovedinnholdet eller bunnen. Det kommer av seg selv når nettsiden er bygget med vanlige elementer. Se [Inne i et kundevink](help:events/inside-a-lead).

## Slå av telling for én lenke {#ignore-a-link}

Har du et nummer som ikke er for kunder, for eksempel en vakttelefon for ansatte, merker du det med `data-site-ignore`:

```html
<a href="tel:22334455" data-site-ignore>Vakttelefon for ansatte</a>
```

Det virker også på et skjema, eller på en hel del av siden. Da gjelder det alt inni.

## Gi et skjema et eget navn {#name-a-form}

Har du flere skjemaer, kan du gi dem hvert sitt navn i stedet for at alle heter «Sendte skjema». Se [Merk egne kundevink](help:events/mark-your-own#form).
