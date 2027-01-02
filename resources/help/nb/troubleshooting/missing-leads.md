---
title: Kundevink mangler
summary: Besøkene kommer, men trykk på telefonnummeret eller skjemaet blir ikke talt. Her er de vanligste årsakene.
---
## Telefonnummeret er ikke en lenke {#number-is-not-a-link}

Dette er den vanligste årsaken. Trykk telles bare på lenker som begynner med `tel:`.

```html
<!-- Telles ikke -->
<p>Ring oss på 55 12 34 56</p>

<!-- Telles -->
<p>Ring oss på <a href="tel:+4755123456">55 12 34 56</a></p>
```

Slik sjekker du: hold pekeren over nummeret på en PC. Blir den til en hånd, er det en lenke.

Det samme gjelder e-post. Adressen må være en lenke som begynner med `mailto:`.

## Nummeret er et bilde, eller skrives ut av kode {#number-is-an-image}

Noen nettsider skjuler nummeret bak en knapp som «Vis nummer», eller setter det sammen med kode for å unngå søppel. Merk knappen selv:

```html
<button data-site-event="Viste telefonnummer" data-site-lead>Vis nummer</button>
```

## Skjemaet telles ikke {#form-not-counted}

| Årsak | Løsning |
| --- | --- |
| Skjemaet ligger i en ramme fra et annet nettsted, som HubSpot, Typeform eller Google Forms. | Vi kan ikke se inn i rammen. Bruk en [takkeside](help:events/mark-your-own#thank-you-page). |
| Skjemaet sendes med egen kode, uten at nettleseren «sender» det. | [Tell det fra JavaScript](help:events/javascript) når sendingen gikk bra. |
| Skjemaet ligner et søk, en innlogging eller en handlekurv. | Gi det et eget navn med `data-site-event` og `data-site-lead`. |
| Skjemaet har et felt som heter `q` eller `s`, eller et passordfelt. | Vi tror det er et søk eller en innlogging. Merk det som over. |

## Det telles, men ikke som kundevink {#counted-as-event}

Se under **Andre hendelser** på dashbordet. Ligger det der, mangler `data-site-lead` i koden. Gjelder det telefon, e-post eller skjema, er handlingen satt til «Annen hendelse» under Innstillinger, på siden **Hva som telles**. Se [Velg hva som teller](help:events/choose-what-counts).

## Jeg trykket flere ganger, men ser bare ett {#only-one-counted}

Slik skal det være. Samme handling telles én gang per besøk.

Vil du teste på nytt, vent en halvtime, eller bruk et privat vindu på en annen enhet.

## Det er merket med `data-site-ignore` {#ignored}

Sjekk at lenken, eller noe rundt den, ikke har `data-site-ignore`.

## Siden er holdt utenfor {#page-excluded}

Bruker du `data-pages`, telles ingenting fra sider som ikke står på lista.

## «Hvor på siden» er tomt {#placement-empty}

Plasseringen leses fra hvordan nettsiden er bygget. Mangler elementene `<header>`, `<nav>`, `<main>` og `<footer>`, har vi ingenting å vise. Se [Inne i et kundevink](help:events/inside-a-lead#where-on-the-page).

## For mange kundevink {#too-many-leads}

- **Interne numre og e-postadresser** kan holdes utenfor med `data-site-ignore`.
- **E-postlenken brukes mest av selgere.** Gjør den til en annen hendelse under Innstillinger.
- **En takkeside som kan nås direkte.** Pass på at den bare vises etter at handlingen er gjort.

## Se hva som sendes {#see-what-is-sent}

Nettleseren kan vise deg hvert trykk idet det sendes. Se [Sjekk at det virker](help:getting-started/check-it-works#see-what-is-sent).
