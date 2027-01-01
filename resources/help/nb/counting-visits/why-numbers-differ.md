---
title: Hvorfor tallene er ulike
search: Hvorfor viser Google Analytics og andre verktøy ulike besøkstall?
summary: Google Analytics sier 800, vi sier 943, og serveren sier 4 000. Alle kan ha rett. Her er hvorfor.
---
Har du to verktøy på samme nettside, viser de aldri det samme. Det betyr sjelden at noe er galt. De teller ulike ting, på ulike måter.

## De vanligste årsakene {#common-causes}

### Besøkende telles forskjellig {#visitors-counted-differently}

%name% teller besøkende per dag, fordi vi ikke kjenner igjen noen fra dag til dag. Verktøy med informasjonskapsler kjenner igjen folk i måneder. For en uke eller en måned viser vi derfor **flere** besøkende enn dem. For én enkelt dag skal tallene være like.

### Samtykke {#consent}

Verktøy som bruker informasjonskapsler, skal bare telle dem som har sagt ja i samtykkeboksen. Sier halvparten nei, mangler halvparten av besøkene. Dette er ofte den største forskjellen.

### Blokkering {#blocking}

Reklameblokkere og nettlesere med sporingsvern stopper mange statistikkverktøy. Hvilke som stoppes, varierer. Se [Reklameblokkere](help:counting-visits/ad-blockers).

### Roboter {#bots}

Verktøy er ulikt strenge mot roboter. Serverlogger teller alt. Se [Roboter](help:counting-visits/bots).

### Når et besøk slutter {#when-a-visit-ends}

De fleste verktøy avslutter et besøk etter 30 minutter uten aktivitet, men ikke alle. Noen starter også et nytt besøk ved midnatt, eller når kilden endrer seg.

### Tidssone {#time-zone}

Vi teller døgn i tidssonen du har valgt for nettstedet. Et verktøy som er satt opp med en annen tidssone, deler dagene et annet sted.

### Hvor koden ligger {#where-the-code-is}

Ligger den ene koden i toppen av siden og den andre i bunnen, rekker ikke den i bunnen å kjøre når noen går videre med en gang.

## Sammenlignet med bestemte verktøy {#compared-with-other-tools}

| Verktøy | Typisk forskjell | Hvorfor |
| --- | --- | --- |
| Google Analytics | Viser ofte færre besøk enn oss. | Krever samtykke, og blokkeres av mange. |
| Google Search Console | Viser «klikk», som ikke er det samme som besøk. | Teller klikk i søkeresultatet, også dem som aldri rakk å laste siden. Gjelder også [søkeordene på dashbordet](help:dashboard/search-terms). |
| Facebook og andre annonseverktøy | Viser ofte flere klikk enn vi ser besøk. | Teller klikk på annonsen. Mange lukker siden før den er lastet. |
| Serverlogger og statistikken til webhotellet | Viser mye høyere tall. | Teller roboter, og ofte hver fil som et treff. |
| Andre verktøy uten informasjonskapsler | Skal ligge nær oss. | Små forskjeller i robotfilter og blokkering. |

## Slik sammenligner du riktig {#how-to-compare}

1. Velg **én dag**, ikke en måned. Da forsvinner forskjellen i hvordan besøkende telles.
2. Sammenlign **sidevisninger** før besøkende. Det tallet har færrest tolkninger.
3. Sjekk at begge kodene ligger på **alle** sidene.
4. Sjekk **tidssonen** i det andre verktøyet.
5. Regn med 5 til 20 prosent forskjell selv når alt er riktig.

## Hva du gjør med det {#what-to-do}

Velg ett verktøy som fasit for hvert spørsmål, og hold deg til det. Forskjellen mellom to verktøy er mindre viktig enn forskjellen fra forrige måned i det samme verktøyet.
