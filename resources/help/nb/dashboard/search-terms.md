---
title: Søkeord fra Google
search: Se søkeordene fra Google Search Console i dashbordet
summary: Koble til Google Search Console, og se hva folk søkte etter da de fant nettsiden din.
---
Når noen kommer fra Google, forteller ikke nettleseren hva de søkte etter. Google vet det, og viser det til eieren av nettsiden i det gratis verktøyet Google Search Console. Kobler du det til, får du søkeordene på dashbordet, under de andre tabellene.

![Kortet Søkeord på Google, med klikk, visninger, klikkrate og plassering for hvert søkeord.](image:dashboard-search-terms "Søkeordene er oppdiktede eksempler.")

## Koble til {#connect}

1. Åpne **Innstillinger**, og velg **Søkeord fra Google** i menyen til venstre.
2. Trykk **Koble til Google**, og logg inn med Google-kontoen som har tilgang til nettstedet i Search Console.
3. Sett krysset for Search Console når Google spør hva vi skal få lov til. Uten det får vi ingen søkeord.
4. Når du kommer tilbake, viser et vindu at Google er koblet til. Velg hvilket nettsted i Search Console tallene skal hentes fra, og trykk **Hent søkeordene**. Kjenner vi igjen nettstedet, er det valgt på forhånd.

![Vinduet som viser at Google er koblet til, med en liste der du velger nettsted.](image:google-choice)

Søkeordene for de siste fire ukene kommer med en gang. Resten, inntil 16 måneder tilbake, hentes i løpet av noen timer. Etterpå kommer nye tall av seg selv flere ganger om dagen.

![Siden Søkeord fra Google under Innstillinger, etter at Google er koblet til.](image:settings-google)

### Er ikke nettstedet i Search Console? {#not-in-search-console}

Legg det til først:

1. Gå til [Google Search Console](https://search.google.com/search-console) og logg inn.
2. Legg til nettstedet ditt. Velger du **Domene**, får du med alle adressene, både med og uten `www`.
3. Følg veiledningen til Google for å bevise at nettstedet er ditt.
4. Kom tilbake hit og koble til.

Et nytt nettsted har ingen tall de første dagene. Google begynner å samle når nettstedet er lagt til.

## Hva tallene betyr {#what-the-numbers-mean}

Øverst står det kort hvordan det gikk: hvor mange ganger Google viste nettsiden, og hvor mange klikk det ga. Under står det hvor stor del av visningene som ble til klikk, og omtrent hvilken side i søket plasseringen svarer til. Vi regner med ti treff på hver side.

Tabellen viser det samme for hvert søkeord:

| Kolonne | Betyr |
| --- | --- |
| **Klikk** | Hvor mange ganger noen trykket på nettsiden din i søkeresultatet. |
| **Visninger** | Hvor mange ganger nettsiden din var med i søkeresultatet. |
| **Klikkrate** | Andelen av visningene som ble til et klikk. |
| **Plassering** | Hvor langt ned du sto i snitt. 1 er øverst. |

På mobil vises bare klikk og plassering.

## Slik bruker du dem {#how-to-use-them}

- **Mange visninger og få klikk:** Folk ser deg, men velger noen andre. Se om tittelen og beskrivelsen på siden svarer på det de søkte etter.
- **Plassering mellom 5 og 15:** Her er det ofte mest å hente. Skriv mer og bedre om akkurat det temaet.
- **Søk du ikke har en egen side om:** Lag en.

## Se hele lista {#full-list}

Trykk på ikonet med to piler øverst til høyre på kortet. Der kan du søke og sortere. Pilen til høyre på en rad viser utviklingen over tid, med to linjer i samme graf:

- **Visninger** er den hele, grønne linjen. Tallene står til venstre.
- **Plassering** er den stiplede, lilla linjen. Tallene står til høyre, med 1 øverst. Går linjen opp, har du klatret på Google.

Hold pekeren over en dag, eller trykk på den, for å se visninger, klikk og plassering. Dager uten visninger har ingen plassering, og der er det et hull i den lilla linjen. Skraverte dager har Google ikke gitt oss tall for ennå.

De to linjene har hver sin skala. At de krysser hverandre, betyr derfor ingenting i seg selv.

![Hele lista over søkeord i et eget vindu, der én rad er åpnet og viser visninger og plassering over tid.](image:search-terms-full-list)

## Hvorfor stemmer det ikke med resten av dashbordet? {#why-it-differs}

Dette er Googles egne tall, ikke våre. Derfor holder vi dem for seg selv:

- **De er forsinket.** Google er vanligvis et par dager på etterskudd. Under kortet står det hvilken dag de nyeste tallene er fra. Velger du bare i dag, er kortet som regel tomt, og det står at Google ikke er klar med tallene.
- **Noen søk mangler.** Google skjuler søk som få har gjort, av hensyn til personvernet. Vi henter dessuten høyst 1000 søkeord per dag. Klikkene er med i summen, men ikke i lista.
- **Et klikk er ikke et besøk.** Noen lukker siden før den er lastet, og noen trykker flere ganger.
- **Google følger klokka i California.** Et søk tidlig om morgenen i Norge kan havne på dagen før.
- **Filtrene gjelder ikke her.** Vi kan ikke vite hvilket besøk eller [kundevink](help:events/what-is-a-lead) som kom fra hvilket søk.

Det gjelder bare vanlige søk på Google, ikke Bing eller andre søkemotorer.

## Hvem som ser søkeordene {#who-sees-search-terms}

Alle som ser dashbordet, også med [delt lenke](help:sharing/share-link) eller invitasjon. Søkeordene er aldri med på den [offentlige siden](help:sharing/public-statistics).

## Hva Google får vite {#what-google-learns}

Ingenting om de besøkende. Vi spør Google om tallene, og sender bare hvilket nettsted og hvilke dager det gjelder. Vi har bare lov til å lese. Nøkkelen vi får fra Google, lagres kryptert. Se [Hva vi leser og lagrer](help:privacy/what-we-collect#search-terms).

## Koble fra {#disconnect}

Trykk **Koble fra og slett søkeordene** under **Innstillinger**, på siden **Søkeord fra Google**. Da slettes nøkkelen og alle søkeordene hos oss. Tallene hos Google blir stående, så du kan koble til igjen senere.

Du kan også fjerne tilgangen hos Google, under [tredjepartstilgang på Google-kontoen](https://myaccount.google.com/connections). Da kommer det ingen nye tall, men de gamle blir stående til du kobler fra hos oss.

## Når Google slipper oss ut {#when-google-logs-us-out}

Står det at Google ikke slipper oss inn lenger, er tilgangen fjernet hos Google, eller så har kontoen mistet tilgangen til nettstedet. Trykk **Koble til på nytt**. Tallene du hadde, blir stående.
