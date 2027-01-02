---
title: Samtykke
search: Samtykke til informasjonskapsler: hva er et gyldig samtykke?
summary: Hva et gyldig samtykke er, hvordan en samtykkeboks bør se ut, og hva vi kan og ikke kan si om %name%.
---
> **Merk:** Dette er en forklaring, ikke juridisk rådgivning.

## Hva et gyldig samtykke er {#valid-consent}

Et samtykke etter GDPR skal være:

| Krav | Betyr |
| --- | --- |
| **Frivillig** | Et reelt valg. Nettsiden skal virke selv om svaret er nei. |
| **Spesifikt** | Ett samtykke per formål. Statistikk og markedsføring er to spørsmål. |
| **Informert** | Den besøkende skal vite hva de sier ja til, og til hvem. |
| **Utvetydig** | Gitt med en aktiv handling. Ferdig avkryssede bokser gjelder ikke. Å bla videre på siden gjelder ikke. |
| **Dokumenterbart** | Du må kunne vise at samtykket ble gitt. |
| **Like lett å trekke tilbake** | Det skal være like enkelt å si nei senere som det var å si ja. |

Nkom og Datatilsynet legger til en ting som er blitt viktig i praksis: **det skal være like lett å si nei som å si ja.**

## En god samtykkeboks {#a-good-consent-banner}

- **Ja og nei på samme nivå.** To like store knapper, like tydelige. Ikke «Godta alle» i grønt og «Innstillinger» som en grå lenke.
- **Ingenting starter før svaret.** Verktøy som krever samtykke, lastes først etter et ja.
- **Vanlig språk.** «Vi vil telle besøk for å forbedre nettsiden» er bedre enn «Vi og våre 214 partnere behandler data».
- **Ett valg per formål.** Statistikk for seg, markedsføring for seg.
- **En vei tilbake.** En lenke nederst på alle sider, for eksempel «Endre samtykke».

## Det du bør unngå {#what-to-avoid}

- Farger og størrelser som dytter folk mot ja.
- «Ved å bruke nettsiden godtar du …». Det er ikke et samtykke.
- Bokser som dukker opp igjen hver gang noen sier nei.
- Å stenge innholdet for dem som sier nei, uten et reelt alternativ.
- Lange lister med «berettiget interesse» som er slått på fra start.

## Trenger alt samtykke? {#does-everything-need-consent}

Nei. Det som er strengt nødvendig for en tjeneste brukeren har bedt om, er unntatt. Innlogging og handlekurv er typiske eksempler. Se [Ekomloven og informasjonskapsler](help:privacy/cookie-rules#two-exceptions).

## Hva vi kan si om vår egen statistikk {#our-own-statistics}

Vi har laget %name% for å behandle så lite som mulig:

- Koden setter ingen informasjonskapsler og lagrer ingenting i nettleseren.
- Den leser ikke kjennetegn som brukes til fingeravtrykk.
- IP-adressen lagres ikke sammen med besøket. Den kan havne i [feilloggen](help:privacy/what-we-collect#error-log) når noe går galt.
- Ingen kan følges fra dag til dag eller fra nettsted til nettsted.

Alt dette er beskrevet i [Hva vi leser og lagrer](help:privacy/what-we-collect).

**Det vi ikke kan love, er at du slipper å be om samtykke.** Det rettslige grunnlaget for %name% er ikke vurdert av en jurist ennå, og det finnes ingen avgjørelse fra Nkom eller Datatilsynet om verktøy som vårt. Vi kommer derfor ikke til å skrive at samtykke ikke trengs.

Det er du som eier nettsiden, og du som har ansvaret for vurderingen. Slik kan du gå fram:

1. Les [Ekomloven og informasjonskapsler](help:privacy/cookie-rules), særlig delen om verktøy uten informasjonskapsler.
2. Spør den som gir deg juridiske råd, eller Datatilsynet og Nkom.
3. Velger du å be om samtykke, laster du kodelinjen først etter et ja.
4. Uansett hva du lander på: fortell om statistikken i [personvernerklæringen](help:privacy/privacy-policy).

### Slik laster du koden først etter et ja {#load-after-consent}

De fleste samtykkeverktøy kan holde tilbake en kodelinje til den besøkende har svart. Hvordan det gjøres, står i hjelpen til verktøyet. Ofte merker du linjen med en kategori, for eksempel «statistikk».

Lager du det selv, legger du inn linjen fra kode når svaret er ja:

```js
function startStatistikk() {
    const script = document.createElement('script');
    script.defer = true;
    script.src = 'https://%host%/k.js';
    script.dataset.site = 'ID';
    document.head.append(script);
}
```

## Kilder {#sources}

- [Datatilsynet: Samtykke til bruk av informasjonskapsler og andre sporingsteknologier](https://www.datatilsynet.no/personvern-pa-ulike-omrader/internett-og-apper/bruk-av-informasjonskapsler-og-andre-sporingsteknologier/)
- [Datatilsynet: Ny veiledning om samtykke til informasjonskapsler og sporingsteknologier er klar](https://www.datatilsynet.no/aktuelt/aktuelle-nyheter-2025/ny-veiledning-om-samtykke-til-informasjonskapsler-og-sporingsteknologier-er-klar/)
- [Nkom: Informasjonskapsler/cookies](https://www.nkom.no/teknisk/taushetsplikt-og-personvern/elektroniske-spor/informasjonskapsler-cookies)
