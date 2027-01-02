---
title: Hvor dataene ligger
search: Hvor dataene ligger: lagring i Norge og overføring ut av EØS
summary: Tallene dine er lagret i Norge, på servere fra et finsk selskap. Her er hva det betyr, og hva du bør spørre alle leverandører om.
---
## Hvor %name% lagrer {#where-we-store}

Alt vi lagrer om besøkene på nettsiden din, er **lagret i Norge, på servere fra et finsk selskap**.

- Treffene fra nettsiden din går rett til våre servere. Det står ingen mellomstasjon eller noe innholdsnettverk imellom.
- Stedet slås opp i en liste som ligger på vår egen server. IP-adressen sendes ikke til noen.
- Kodelinjen hentes fra vår egen adresse, ikke fra et nettverk hos en tredjepart.
- Sikkerhetskopiene ligger hos det samme finske selskapet, UpCloud, i 30 dager.

### E-post {#email}

Mandagsmailen og invitasjoner sendes med Mailgun, fra EU. Mailgun får e-postadressen til mottakeren og innholdet i e-posten, men ingenting om enkeltbesøk. Rapporten inneholder bare summer.

### Feilmeldinger {#error-messages}

Feilloggene ligger på serveren i Norge. Vi planlegger å bruke Sentry til å varsle oss om feil, med lagring i EU. Det er ikke tatt i bruk ennå.

### Tilgang fra USA {#access-from-usa}

Vi styrer serveren med Laravel Forge, som har tilgang til den. Både Laravel og Mailgun er amerikanske selskaper. De oppgir at de er sertifisert under *EU-U.S. Data Privacy Framework*. Det samme gjelder Sentry, når vi tar det i bruk. Detaljene står i [databehandleravtalen](https://%host%/data-processing-agreement#subprocessors).

## Hvorfor stedet betyr noe {#why-location-matters}

GDPR gjelder i hele EU og EØS, og opplysninger kan flyte fritt innenfor det området. Det er når opplysninger sendes *ut*, at det blir vanskelig.

## Overføring ut av EU og EØS {#transfers-outside-eea}

Skal personopplysninger sendes til et land utenfor EU og EØS, må det finnes et grunnlag for overføringen. De vanligste er:

- **En beslutning fra EU-kommisjonen** om at landet har godt nok vern. Det finnes for blant annet Storbritannia, Sveits og Japan.
- **Standardavtaler** (*Standard Contractual Clauses*) mellom den som sender og den som mottar, sammen med en vurdering av om vernet holder i praksis.

### USA {#usa}

USA er det landet flest spør om, fordi de største leverandørene er amerikanske.

- I 2020 opphevet EU-domstolen den daværende ordningen, Privacy Shield, i dommen kjent som Schrems II.
- I 2023 kom en ny ordning, *EU-U.S. Data Privacy Framework*. Amerikanske selskaper som er sertifisert under den, kan motta opplysninger.
- Ordningen har vært angrepet i retten. Sjekk hva som gjelder nå hos [Datatilsynet](https://www.datatilsynet.no).

Dette er bakgrunnen for at mange europeiske virksomheter har sett etter europeiske alternativer til amerikanske verktøy.

## Spørsmål å stille alle leverandører {#questions-for-vendors}

Disse spørsmålene gjelder like mye for nyhetsbrev, booking og regnskap som for statistikk:

1. **Hvor lagres dataene?** Land, ikke bare «i skyen».
2. **Hvem eier serverne?** Og hvilket land hører det selskapet hjemme i?
3. **Hvilke underleverandører brukes?**
4. **Sendes noe ut av EU og EØS?** I så fall på hvilket grunnlag?
5. **Hva lagres, og hvor lenge?**
6. **Kan jeg få en databehandleravtale?**
7. **Hva skjer med dataene når jeg sier opp?**

En leverandør som svarer tydelig på alle sju, er som regel grei å ha med å gjøre.

## Våre svar {#our-answers}

| Spørsmål | Svar |
| --- | --- |
| Hvor lagres dataene? | I Norge. |
| Hvem eier serverne? | Et finsk selskap. |
| Hvilke underleverandører brukes? | UpCloud, Laravel Forge og Mailgun. Sentry er planlagt. Se [listen](https://%host%/data-processing-agreement#subprocessors). |
| Sendes noe ut av EU og EØS? | Vi lagrer ikke noe utenfor EØS, men to av underleverandørene er amerikanske og kan nå opplysninger derfra. Se [Tilgang fra USA](#access-from-usa). |
| Hva lagres, og hvor lenge? | Se [Hva vi leser og lagrer](help:privacy/what-we-collect). |
| Databehandleravtale? | Ja, [her er den](https://%host%/data-processing-agreement). Se også [Roller og ansvar](help:privacy/roles#dpa-with-us). |
| Når jeg sier opp? | Sletter du nettstedet, slettes alle tallene for godt. Sikkerhetskopiene slettes i løpet av 30 dager. |
