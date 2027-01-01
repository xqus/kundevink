---
title: Kundevink mangler
summary: Besøkene kommer, men trykk på telefonnummeret eller skjemaet blir ikke talt. Her er de vanligste årsakene.
---
## Telefonnummeret er ikke en lenke

Dette er den vanligste årsaken. Trykk telles bare på lenker som begynner med `tel:`.

```html
<!-- Telles ikke -->
<p>Ring oss på 55 12 34 56</p>

<!-- Telles -->
<p>Ring oss på <a href="tel:+4755123456">55 12 34 56</a></p>
```

Slik sjekker du: hold pekeren over nummeret på en PC. Blir den til en hånd, er det en lenke.

Det samme gjelder e-post. Adressen må være en lenke som begynner med `mailto:`.

## Nummeret er et bilde, eller skrives ut av kode

Noen nettsider skjuler nummeret bak en knapp som «Vis nummer», eller setter det sammen med kode for å unngå søppel. Merk knappen selv:

```html
<button data-site-event="Viste telefonnummer" data-site-lead>Vis nummer</button>
```

## Skjemaet telles ikke

| Årsak | Løsning |
| --- | --- |
| Skjemaet ligger i en ramme fra et annet nettsted, som HubSpot, Typeform eller Google Forms. | Vi kan ikke se inn i rammen. Bruk en [takkeside](hjelp:kundevink/merk-egne#en-takkeside). |
| Skjemaet sendes med egen kode, uten at nettleseren «sender» det. | [Tell det fra JavaScript](hjelp:kundevink/fra-javascript) når sendingen gikk bra. |
| Skjemaet ligner et søk, en innlogging eller en handlekurv. | Gi det et eget navn med `data-site-event` og `data-site-lead`. |
| Skjemaet har et felt som heter `q` eller `s`, eller et passordfelt. | Vi tror det er et søk eller en innlogging. Merk det som over. |

## Det telles, men ikke som kundevink

Se under **Andre hendelser** på dashbordet. Ligger det der, mangler `data-site-lead`, eller så er handlingen satt til «Annen hendelse» under Innstillinger. Se [Velg hva som teller](hjelp:kundevink/velg-hva-som-teller).

## Jeg trykket flere ganger, men ser bare ett

Slik skal det være. Samme handling telles én gang per besøk.

Vil du teste på nytt, vent en halvtime, eller bruk et privat vindu på en annen enhet.

## Det er merket med `data-site-ignore`

Sjekk at lenken, eller noe rundt den, ikke har `data-site-ignore`.

## Siden er holdt utenfor

Bruker du `data-pages`, telles ingenting fra sider som ikke står på lista.

## «Hvor på siden» er tomt

Plasseringen leses fra hvordan nettsiden er bygget. Mangler elementene `<header>`, `<nav>`, `<main>` og `<footer>`, har vi ingenting å vise. Se [Inne i et kundevink](hjelp:kundevink/inne-i-et-kundevink#hvor-pa-siden).

## For mange kundevink

- **Interne numre og e-postadresser** kan holdes utenfor med `data-site-ignore`.
- **E-postlenken brukes mest av selgere.** Gjør den til en annen hendelse under Innstillinger.
- **En takkeside som kan nås direkte.** Pass på at den bare vises etter at handlingen er gjort.

## Se hva som sendes

Nettleseren kan vise deg hvert trykk idet det sendes. Se [Sjekk at det virker](hjelp:kom-i-gang/sjekk-at-det-virker#se-selv-hva-som-sendes).
