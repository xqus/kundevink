---
title: Roboter
search: Roboter og falsk trafikk i nettstatistikken
summary: En stor del av trafikken på nettet er maskiner. Slik holder vi dem ute av tallene, og dette slipper likevel gjennom.
---
Søkemotorer, KI-tjenester, prisroboter, overvåkingstjenester og angripere besøker nettsiden din hele døgnet. For en liten nettside kan de være flere enn menneskene.

## Slik holder vi dem ute {#how-we-keep-them-out}

- **Koden må kjøres.** De enkleste robotene henter bare teksten på siden og kjører aldri kode. De sender derfor aldri et treff.
- **Kjente roboter avvises.** Treff fra programmer som sier at de er en robot, som Googlebot og Bingbot, telles ikke. Vi bruker en åpen liste som oppdateres jevnlig.
- **Automatiske nettlesere sender ingenting.** Nettlesere som styres av et program, melder fra om det, og da sender koden ingenting.
- **Treff uten nettlesernavn avvises.**
- **For mange treff fra samme besøkende stoppes.** Ingen mennesker åpner hundrevis av sider i minuttet.

## Det som slipper gjennom {#what-gets-through}

Ingen filter er tette. Roboter som er laget for å ligne mennesker, med en ekte nettleser og et vanlig navn, kan bli talt.

### Tegn på roboter i tallene {#signs-of-bots}

- En plutselig topp i besøk, uten at kundevink følger med.
- Mange besøk fra ett land du ikke har kunder i.
- Mange besøk med nøyaktig én sidevisning og ingen tid på siden.
- Mange besøk fra en uvanlig nettleser eller et uvanlig system.

Bruk [filtre](help:dashboard/filters-and-views) for å se nærmere på toppen: trykk på landet eller nettleseren, og se om resten av tallene ser menneskelige ut.

## Falske skjemaer {#fake-forms}

Søppelpost gjennom kontaktskjemaet sendes ofte rett til serveren din, uten at nettsiden åpnes. De ser vi ikke, og de telles ikke som kundevink.

Roboter som fyller ut skjemaet i en ekte nettleser, kan bli talt. Får du mye søppel, er det skjemaet som bør sikres, for eksempel med et skjult felt som bare roboter fyller ut.

## Overvåkingstjenester {#monitoring-services}

Bruker du en tjeneste som sjekker at nettsiden er oppe, gjør den det vanligvis uten å kjøre kode, og telles ikke. Ser du den likevel i tallene, kan du be tjenesten om å ikke kjøre JavaScript.

## KI-assistenter {#ai-assistants}

Når en person spør ChatGPT eller en annen assistent og trykker på lenken til nettsiden din, er det et vanlig besøk. Det vises under kanalen **KI-assistenter**.

Når assistenten selv henter siden din for å lese den, er det en robot, og telles ikke.
