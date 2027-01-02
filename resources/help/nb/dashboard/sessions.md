---
title: Økter
summary: Ett besøk per rad, med sidene i den rekkefølgen de ble åpnet.
---
Dashbordet viser summer. **Økter** viser enkeltbesøk: hvor det kom fra, hvilke sider som ble åpnet i hvilken rekkefølge, og om det endte med et kundevink.

![Lista over økter. Hver rad har navn, tidspunkt, sidene som ble åpnet, kilde, enhet og tid.](image:sessions)

## Hva du kan bruke det til {#what-to-use-it-for}

- **Se veien til et kundevink.** Hvilke sider leste de før de ringte?
- **Finne ut hvor folk gir opp.** Besøk som går forsiden, priser, og så ut, forteller noe om prissiden.
- **Sjekke at koden virker.** Ditt eget besøk dukker opp her etter noen sekunder.

## Hva en økt inneholder {#what-a-session-contains}

| Kolonne | Viser |
| --- | --- |
| Økt | Navnet på økten, for eksempel «Arctic Otter 340». Trykk på det for å åpne den. |
| Når | Når besøket begynte, i nettstedets tidssone. |
| Hva skjedde | Adressene til sidene i rekkefølge, med tydelig skrift. Åpnes samme side flere ganger på rad, står det for eksempel «/priser × 3». Etter sidene står de to første kundevinkene. «+3» betyr at det er tre til. |
| Kom fra | Henviseren. |
| Enhet | Flagget til landet, logoen til nettleseren og systemet, og om det var mobil, PC eller nettbrett. Hold pekeren over et ikon for å se navnet. |
| Tid | Hvor lenge nettsiden var synlig. |

Et grått ikon betyr at vi ikke vet hvilket land, hvilken nettleser eller hvilket system det var, eller at vi ikke har et bilde for det. Perioden velger du øverst til høyre.

## Inne i en økt {#inside-a-session}

![En økt. Til venstre når den begynte, kilde, enhet og sted. Til høyre alt som skjedde, i rekkefølge.](image:session)

Hver økt har sin egen side. Der ser du hele veien gjennom nettstedet, med alle sider, hendelser og kundevink, og klokkeslett.

Sidene står med samme skrift som overskriftene, så de er lette å skille fra det den besøkende gjorde. Ikonet foran viser hva slags linje det er:

- **Ark:** en side ble åpnet. Ved siden av står tittelen på siden og adressen. Er adressen lang, blir den kortet ned. Hold pekeren over for å se hele. Trykk på pilen bak adressen for å åpne siden i en ny fane.
- **Telefonrør, konvolutt eller papirfly:** et trykk på telefonnummeret, et trykk på e-postadressen eller et sendt skjema.
- **Blink:** et [sidemål](help:events/goals#page) ble nådd.
- **Peker:** andre hendelser.

Kundevink har gul bakgrunn. Ved hvert trykk står det hvor på siden det var, for eksempel Sidefelt eller Bunn. Trykk på et kundevink for å se mer om det. Gjør noen det samme en gang til i samme økt, står det «igjen» bak. Det teller ikke som et nytt kundevink.

### Hvorfor heter den Arctic Otter? {#session-names}

Et navn er lettere å huske og snakke om enn et nummer. Navnet er tilfeldig: det lages bare av løpenummeret til økten, og har ingenting med den besøkende, stedet eller enheten å gjøre.

Neste besøk får et nytt navn, også når det er samme person. To økter med samme ord og ulikt nummer har ingenting med hverandre å gjøre.

## Hva en økt ikke inneholder {#what-a-session-lacks}

Et besøk kan ikke kobles til en person. Vi lagrer ikke IP-adresse, navn eller noe annet som sier hvem det var.

Besøk kan heller ikke følges fra dag til dag. Kommer samme person tilbake i morgen, er det et nytt besøk uten kobling til det i dag. Hvorfor står i [Telling uten informasjonskapsler](help:counting-visits/cookieless).

## Hvor lenge {#how-long}

Enkeltbesøk slettes etter %days% dager. Summene per dag blir stående.

## Hvem ser økter {#who-sees-sessions}

Alle som er logget inn med tilgang til nettstedet. Økter er aldri med på [den offentlige siden](help:sharing/public-statistics).
