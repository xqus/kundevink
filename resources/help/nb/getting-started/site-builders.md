---
title: WordPress, Wix, Squarespace og andre
search: Sporingskode i WordPress, Wix, Squarespace, Shopify og Webflow
summary: Hvor du limer inn kodelinjen i de vanligste verktøyene for å lage nettsider.
---
Alle verktøyene har et sted for «egen kode i head». Menyene får nye navn fra tid til annen, så finner du ikke valget der vi sier, søk etter «custom code» eller «header code» i hjelpen til verktøyet.

Kodelinjen finner du under **Innstillinger**, på siden **Sporingskode**. Se [Legg inn sporingskoden](help:getting-started/install).

## WordPress {#wordpress}

Du har to veier:

- **Med et tillegg.** Installer et tillegg for kode i toppfeltet, for eksempel WPCode. Lim inn linjen i feltet for *Header*, og lagre.
- **I temaet.** Har du et eget tema eller barnetema, limer du linjen inn i `header.php` rett før `</head>`. Gjør du det i et tema du ikke har laget selv, forsvinner endringen neste gang temaet oppdateres.

Bruker du et tillegg for hurtigbuffer (cache), tøm bufferen etterpå.

> **Merk:** Contact Form 7 teller vi først når meldingen faktisk er sendt. Andre skjematillegg telles når skjemaet sendes inn. Se [Dette telles av seg selv](help:events/counted-automatically).

## Wix {#wix}

Gå til **Innstillinger** og deretter **Egendefinert kode** (*Custom code*). Legg til koden, velg *Alle sider* og plasseringen *Head*. Wix krever et betalt abonnement med eget domene for dette.

## Squarespace {#squarespace}

Gå til **Innstillinger**, **Avansert** og **Kodeinjeksjon** (*Code injection*). Lim inn linjen i feltet *Header*. Kodeinjeksjon finnes bare i noen av abonnementene.

## Shopify {#shopify}

Gå til **Nettbutikk**, **Temaer**, og velg **Rediger kode** på temaet ditt. Åpne `theme.liquid` og lim inn linjen rett før `</head>`.

Kassen i Shopify ligger utenfor temaet, så selve betalingen ser vi ikke. Bruk siden kunden kommer til etterpå hvis du vil telle fullførte kjøp. Se [takkesider](help:events/mark-your-own#thank-you-page).

## Webflow {#webflow}

Gå til **Site settings**, **Custom code**, og lim inn linjen i feltet *Head code*. Publiser nettstedet på nytt.

## Google Tag Manager {#google-tag-manager}

Du kan legge linjen inn som en *Custom HTML*-tagg som kjører på alle sider. Vi anbefaler likevel å lime den rett inn i nettsiden: da lastes den tidligere, og den virker også hos besøkende som blokkerer Tag Manager.

## Nettsider som er laget som en app {#single-page-apps}

Nettsider laget med React, Vue, Svelte, Next.js og lignende bytter side uten å laste på nytt. Det håndterer koden av seg selv: hver gang adressen endres, telles en ny sidevisning. Legg linjen i malen som lastes først.

## Virker det? {#does-it-work}

Åpne nettsiden, og se etter besøket i dashbordet. Mer i [Sjekk at det virker](help:getting-started/check-it-works).

> **Merk:** Vi har ikke prøvd hvert av disse verktøyene selv. Stegene følger verktøyenes egne veiledninger slik de var da dette ble skrevet.
