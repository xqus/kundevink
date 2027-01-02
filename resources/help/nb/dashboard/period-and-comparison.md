---
title: Periode og sammenligning
summary: Velg tidsrommet du vil se, bla bakover, og mål det mot forrige periode eller samme tid i fjor.
---
![Menyen for periode er åpen, med ferdige valg og felt for egne datoer.](image:dashboard-period)

## Velg periode {#choose-period}

Trykk på knappen med kalenderen, øverst til høyre, og velg en periode. Første gang ser du de siste 4 ukene. Etter det [husker vi hva du valgte](#remembered).

Under de ferdige valgene kan du skrive inn egne datoer i **Fra** og **Til**.

## Bruk tastaturet {#keyboard}

Bokstaven til høyre for hvert valg er en snarvei. Den virker også når menyen er lukket, men ikke mens du skriver i et felt.

| Tast | Periode |
| --- | --- |
| `N` | Akkurat nå. Åpner [kartet over besøkende](help:dashboard/live). |
| `T` | Siste time |
| `D` | I dag |
| `G` | I går |
| `M` | Denne måneden, til og med i dag |
| `F` | Forrige måned |
| `S` | Siste 7 dager |
| `J` | Siste 14 dager |
| `U` | Siste 4 uker |
| `K` | Siste 3 måneder |
| `H` | Siste 6 måneder |
| `A` | Siste 12 måneder |
| `E` | Hele tiden, fra det første besøket |

## Velg steg i grafen {#chart-step}

Øverst i menyen velger du om hvert punkt i grafen skal være en **dag**, en **uke**, en **måned** eller et **år**. Steg som ikke passer til perioden, er grå. Velger du ny periode, finner vi et steg som passer.

Ser du på én dag, viser grafen time for time. Siste time vises i steg på fem minutter.

Den første og den siste måneden i grafen er ofte ikke hele. Da er tallet lavere uten at besøket har gått ned.

## Bla bakover og framover {#back-and-forward}

Pilene til venstre for perioden flytter deg én hel periode. Ser du på siste 7 dager, går pil venstre til de sju dagene før. Ser du på en måned, går den til måneden før.

## Sammenlign {#compare}

Knappen med **vekta**, ved siden av perioden, bestemmer hva tallene måles mot:

| Valg | Måler mot |
| --- | --- |
| Forrige periode | Like mange dager før perioden. En måned måles mot måneden før. |
| Samme tid i fjor | Like mange dager ett år tidligere. Passer for bedrifter med sesong. |
| Ikke sammenlign | Skjuler endringene og den grå linja i grafen. |

Nederst i menyen, og over grafen, står datoene det måles mot. Hele tiden har ingenting å måles mot.

## Samme ukedager {#same-weekdays}

![Menyen for sammenligning er åpen, med bryteren Samme ukedager slått på.](image:dashboard-comparison)

De fleste nettsider har faste mønstre gjennom uka. Måler du tre måneder mot de tre månedene rett før, havner ofte en mandag mot en lørdag, og grafen blir vanskelig å lese.

Med **Samme ukedager** på flytter vi den andre perioden litt lenger tilbake, så mandag måles mot mandag og helg mot helg. Velger du for eksempel 30 egne dager, måles de mot 30 dager som begynte 35 dager tidligere. Samme tid i fjor blir 52 uker siden, og ikke samme dato.

Bryteren er på fra start, og vi husker valget ditt på alle nettstedene. Er perioden hele uker, som 7 dager eller 4 uker, passer ukedagene uansett.

## Vi husker valgene dine {#remembered}

Neste gang du åpner dashbordet, ser det ut slik du forlot det. Det gjelder også når du bytter nettsted eller logger inn på en annen maskin. Vi husker:

- perioden og steget i grafen
- hva du sammenligner med, og **Samme ukedager**
- nøkkeltallet du valgte, og om grafen viser linjer eller søyler
- fanen du valgte på hvert kort

Perioden følger kalenderen. Velger du **I dag**, ser du alltid dagen i dag, ikke dagen du valgte det. Egne datoer og perioder du har bladd til med pilene, husker vi bare ut dagen. Deretter får du tilbake den forrige perioden du valgte.

[Filtre](help:dashboard/filters-and-views) husker vi ikke, for et glemt filter får tallene til å se feil ut. Lagre heller en visning. Åpner du en lagret visning eller en lenke med en bestemt periode, er det den som gjelder.

Valgene er dine egne. Kollegene dine har sine.

## Hvor langt tilbake kan jeg se? {#how-far-back}

Summer per dag beholder vi, så nøkkeltall og tabeller kan du se for hele tiden nettstedet har vært koblet til.

Enkeltbesøk slettes etter %days% dager. Derfor viser **Økter** og lista over enkeltkundevink bare de siste %days% dagene.

## Tidssone {#time-zone}

Hvert nettsted har sin egen tidssone. Den bestemmer når en dag begynner, hvilke timer grafen viser, og når mandagsmailen kommer. Hvor den besøkende selv er, spiller ingen rolle.

Du velger tidssone når du legger til nettstedet, og kan endre den under **Innstillinger**, på siden **Nettstedet**. Velg byen som er nærmest dem nettstedet er for.

Bytter du tidssone, gjelder den framover. Besøk som allerede er talt, blir ikke flyttet til en annen dag.
