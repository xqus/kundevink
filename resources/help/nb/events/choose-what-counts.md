---
title: Velg hva som teller som kundevink
summary: Slik avgjøres det om en handling er et kundevink eller en annen hendelse, og hvor du endrer det.
---
Hvor du bestemmer det, kommer an på hvordan handlingen telles:

| Handling | Her bestemmer du |
| --- | --- |
| Trykk på telefon og e-post, og sendte skjemaer | Under **Innstillinger**, i delen **Hva som telles som kundevink**. |
| Hendelser du har merket i nettsiden | I koden på nettsiden. |
| Sider som er mål | På målet, under **Mål**. |

## Telefon, e-post og skjema {#change-what-an-action-counts-as}

Disse telles uten noe i koden, så her velger du selv. Velg **Kundevink** eller **Annen hendelse** i nedtrekksmenyen. Valget lagres med en gang.

![Lista med telefon, e-post og skjema, antallet, og en nedtrekksmeny for om de teller som kundevink eller annen hendelse.](image:settings-actions)

Et eksempel: E-postlenken din brukes mest av selgere. Gjør «Trykket på e-post» til en annen hendelse, så forstyrrer den ikke tallet.

Endringen gjelder framover, og for de siste %days% dagene. Eldre tall blir stående slik de var, fordi vi da bare har summene igjen.

## Hendelser du har merket selv {#choice-overrides-marking}

Her er det koden som gjelder. Med `data-site-lead` eller `lead: true` er hendelsen et kundevink, og uten er den en annen hendelse. Se [Merk egne kundevink og hendelser](help:events/mark-your-own).

Under **Merket i nettsiden** på Innstillinger ser du hendelsene vi har fått, og hva de teller som. En ny hendelse dukker opp første gang den skjer. Har du nettopp merket en knapp, trykk på den selv, og last inn siden på nytt.

### Endrer du koden {#old-numbers}

Endringen gjelder fra nå av. Det som allerede er talt, blir stående slik det var.

## Sider som er mål {#goals}

Når du lager et [mål](help:events/goals) for en side, velger du om det skal telle som et kundevink. Åpne målet og trykk på **Endre målet** for å ombestemme deg. Da regner vi de siste %days% dagene på nytt.
