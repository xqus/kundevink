---
title: Reklameblokkere og sporingsvern
search: Reklameblokkere og sporingsvern: hvor mange besøk mister statistikken?
summary: Noen besøkende blokkerer statistikk. Her er hvor mange det gjelder, hva det gjør med tallene, og hva vi mener om det.
---
## Hvem som blokkerer {#who-blocks}

Tre ting kan stoppe kodelinjen før den får sendt noe:

- **Tillegg i nettleseren**, som uBlock Origin og AdGuard.
- **Nettlesere med innebygd vern**, som Brave, og Firefox i streng modus.
- **Filter i nettverket**, som Pi-hole eller DNS-tjenester som blokkerer sporing for hele huset eller hele kontoret.

Hvor mange det gjelder, varierer mye med hvem som besøker deg. På en nettside for utviklere kan det være en tredel. På en nettside for en lokal håndverker er det langt færre. På mobil er det sjeldnere enn på PC.

## Blir %name% blokkert? {#are-we-blocked}

Noen ganger. Blokkeringslistene er laget av frivillige, og de er ulike. Noen blokkerer bare tjenester som følger folk fra nettsted til nettsted. Andre blokkerer all statistikk, også den som ikke lagrer noe om den besøkende.

Når koden blokkeres, skjer dette:

- Besøket telles ikke.
- Kundevink fra det besøket telles heller ikke.
- Nettsiden din virker som før. Ingenting går i stykker.

## Hva det gjør med tallene {#effect-on-numbers}

Tallene dine er litt lavere enn virkeligheten. Hvor mye vet ingen sikkert, for det er nettopp de besøkene vi ikke ser.

Det viktige er at andelen som blokkerer, er omtrent den samme fra uke til uke. Utviklingen er derfor til å stole på, selv om nivået ligger litt lavt.

## Kan man komme rundt det? {#workarounds}

Teknisk ja. Noen verktøy sender statistikken gjennom nettsidens eget domene, slik at blokkeringen ikke ser den.

Vi tilbyr ikke det. Den som har installert en blokkering, har sagt tydelig fra om hva de ønsker. Det bør respekteres, også når statistikken er så skånsom som vi klarer å lage den.

## Er du selv blokkert? {#are-you-blocked}

Ser du ikke dine egne besøk i dashbordet, er en blokkering i din egen nettleser den vanligste årsaken. Prøv i et privat vindu uten tillegg, eller på mobilen. Se [Ingen besøk i dashbordet](help:troubleshooting/no-visits).

## Vil du blokkere selv? {#block-yourself}

Hvordan du gjør det, står i [Slipp å bli talt](help:protect-yourself/opt-out).
