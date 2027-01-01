---
title: Henvisere, kanaler og kampanjer
search: Henvisere, kanaler og kampanjer i dashbordet
summary: Hvor de besøkende kom fra, sortert i kanaler, og hvordan du ser hvilke kampanjer som ga kundevink.
---
## Henvisere {#referrers}

En henviser er nettstedet besøket kom fra. Vi viser navnet, som «Google» eller «Facebook», ikke hele adressen.

Hva noen søkte etter, følger ikke med besøket. Søkeordene kan du hente fra Google i stedet. Se [Søkeord fra Google](help:dashboard/search-terms).

## Kanal {#channel}

Henviserne sorteres i kanaler, så du slipper å legge sammen selv:

| Kanal | Eksempler |
| --- | --- |
| **Søk** | Google, Bing, DuckDuckGo, Ecosia, Yahoo, Kvasir |
| **Sosiale medier** | Facebook, Instagram, LinkedIn, X, TikTok, Snapchat, Pinterest, YouTube, Reddit |
| **Kataloger** | Gule Sider, 1881, Proff, Mittanbud, FINN |
| **KI-assistenter** | ChatGPT, Copilot, Gemini, Claude, Perplexity |
| **E-post** | Gmail, Outlook og lenker merket som e-post eller nyhetsbrev |
| **Annonser** | Besøk fra betalte annonser |
| **Andre nettsteder** | Alt annet som lenker til deg |
| **Direkte** | Besøk der vi ikke vet hvor de kom fra |

### Hva er «Direkte»? {#direct}

Direkte betyr at nettleseren ikke fortalte hvor besøket kom fra. Det skjer når noen skriver inn adressen, bruker et bokmerke, trykker på en lenke i en app eller en SMS, eller kommer fra et sted som skjuler henviseren.

Direkte er altså ikke bare «folk som kjenner deg». Det er også alt vi ikke kan vite. Vil du vite mer om trafikken fra SMS, nyhetsbrev og QR-koder, må du [merke lenkene](help:counting-visits/referrers-and-utm).

### Hvordan kjenner vi igjen annonser? {#ads}

Et besøk havner under Annonser når lenken er merket med et medium som `cpc`, `ppc`, `cpm`, `paid`, `annonse` eller `display`, eller når Google Ads eller Microsoft Ads har lagt på sin egen klikk-kode. Selve koden sender vi ikke videre. Vi merker bare at besøket kom fra en annonse.

## Kampanjer {#campaigns}

Kortet **Kilder** har fanene Kilder, Medier og Kampanjer. De fylles fra merkelappene `utm_source`, `utm_medium` og `utm_campaign` i lenkene dine.

```text
https://eksempel-rorlegger.no/tilbud?utm_source=facebook&utm_medium=annonse&utm_campaign=hostkampanje
```

Har du ikke merket noen lenker, er disse fanene tomme. Slik gjør du det, står i [Henvisere og kampanjemerking](help:counting-visits/referrers-and-utm).

## Se hva som gir kundevink {#what-gives-leads}

Kolonnen Kundevink står ved siden av Besøkende i alle tabellene. En kilde med 40 besøkende og 6 kundevink er mer verdt enn en med 400 besøkende og 2.

Trykk på en rad for å se resten av dashbordet bare for den kilden: hvilke sider de leste, og hva slags kundevink det ble.
