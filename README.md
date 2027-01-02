# Tvinkle

Nettstatistikk for små bedrifter, med henvendelsene først. Et *kundevink* er en henvendelse fra nettsiden: et trykk på telefonnummeret, et trykk på e-postadressen, et sendt skjema eller noe annet eieren har merket.

Laravel (PHP 8.3+), MySQL 8, Blade og litt vanlig JavaScript.

Produktet heter Tvinkle inntil videre. Navnet står bare i `config/app.php`. «Kundevink» er ordet for én henvendelse i grensesnittet. I koden heter den `lead`.

## Kom i gang lokalt

```sh
composer install
npm install && npm run build
cp .env.example .env          # fyll inn DB_PASSWORD
php artisan key:generate
php artisan migrate --seed    # oppdiktede eksempeldata, bare til utvikling
php artisan storage:link
php artisan serve
php artisan schedule:work     # i et eget vindu, behandler treffene
```

Logg inn med `kari@example.com` (ett nettsted) eller `agency@example.com` (webbyrå med whitelabel). Passordet er `password-for-testing`.

## Slik henger det sammen

1. `public/k.js` ligger på kundens nettside og sender treff til `POST /h`.
2. `TrackController` sjekker treffet, slår opp sted, lager dagens besøkskode, kaster IP-adressen og legger resten i `incoming_hits`.
3. `hits:process` gjør treffene om til rader i `visits` og `events`, hvert tiende sekund.
4. `stats:maintain` lagrer dagssummer i `daily_stats`, sletter gårsdagens salt og utløpte rader i `cache`, og sletter enkeltbesøk etter 90 dager.
5. `SiteStats` leser dagssummer for ferdige dager og enkeltbesøk for resten.
6. `reports:send` sender rapporten mandag fra kl. 07 etter klokka der nettstedet hører til. Uten nettsteder i det tidsrommet gjør den ingenting. Den kan kjøres flere ganger uten at noen får den dobbelt.

Hvert nettsted har sin egen tidssone (`sites.timezone`). Dager, timer, grafer og mandagsmailen følger den, så bruk `$site->today()` og ikke serverens klokke. Saltet for en dag slettes når dagen er over for alle nettstedene. Landet i tidssonen styrer også hvilket utsnitt kartet starter med.

Trykk på «besøkende akkurat nå» åpner et kart (`resources/js/live-map.js`). Det spør etter nye treff hvert femte sekund. `places` husker hvor hver by ligger, avrundet til én desimal, fra det første treffet derfra. Hver økt har en egen side på `/sites/{id}/sessions/{dag}/{nummer}`, og kartet lenker dit. Landene i `resources/js/map.json` er fra Natural Earth (fritt tilgjengelig), gjort om til én tegning i Mercator-projeksjon. Ingenting hentes fra en karttjeneste.

`search:fetch` henter søkeord fra Google Search Console for nettstedene som er koblet til (`app/Search`). De ligger i `search_terms`, én rad per søkeord og dag, og raden med tomt søkeord er summen for dagen. Tallene er Googles og blandes aldri med våre egne: ingen filtre, ikke på den offentlige siden. Google skjuler sjeldne søk, så søkeordene summerer til mindre enn dagen.

En besøkende telles én gang per dag. Koden som skiller besøkende fra hverandre, byttes hver natt, så tall for flere dager er summen av dagene.

## Telle hva som helst

```html
<a href="/befaring" data-site-event="Bestilte befaring" data-site-lead>Bestill befaring</a>
<form data-site-event="Ba om pristilbud" data-site-lead>
<div data-site-event-view="Fullførte bestilling" data-site-lead></div>   <!-- takkeside -->
<a href="/prisliste.pdf" data-site-event="Lastet ned prisliste">         <!-- telles, men er ikke et kundevink -->
<a href="tel:22334455" data-site-ignore>Internt nummer</a>
```

```js
window.siteEvent && siteEvent('Booket time', { lead: true });
window.siteEvent && siteEvent('Spilte film');
```

Alt er en hendelse (`event`). De som er merket med `lead`, er kundevink.

Et mål (`goals`) er noe eieren vil følge, og trenger ikke være et kundevink. Har det en sti i `pattern`, som `/takk` eller `/ordre/*` (`App\Support\PathPattern`), er det en side, og `goals.is_lead` sier om det teller som kundevink. Når en sidevisning passer, legger `HitProcessor` til en handling med `goal_id`, én gang per besøk. `App\Stats\Goals` gjør det samme for besøkene vi allerede har når et mål lages eller endres. Uten `pattern` er målet en hendelse med samme navn, og da avgjør koden på nettstedet om den er et kundevink. `action_rules` er eierens valg for telefon, e-post og skjema, og bare dem (`ActionRules::AUTOMATIC`). `GoalStats` regner ut hvor ofte hvert mål nås, og veien dit. Alle typer kundevink er også med i lista over mål.

En trakt (`funnels`, `funnel_steps`) er to til åtte steg som må skje i rekkefølge i samme besøk. Et steg er en side, et mål eller en hendelse. `App\Stats\FunnelStats` teller besøkene med én spørring, og `Rollup` lagrer summen per steg og dag i `funnel_daily_stats`, så tallene finnes også etter at enkeltbesøkene er slettet. `App\Stats\Funnels` lagrer trakten, og teller på nytt fra enkeltbesøkene når stegene endres (`counted_from` er første dag med tall). Et gjentatt kundevink i samme besøk lagres som `kind = 'repeat'`. Det teller bare i trakter.

Når deler av nettstedet krever innlogging, legg `data-pages="/ /priser /hjelp*"` på script-linjen. Da sendes ingenting om de andre sidene. Kall fra JavaScript telles fortsatt, men knyttes til den siste åpne siden.

Bruker nettstedet Content-Security-Policy, må `connect-src` tillate `https://tvinkle.com`, og script-linjen må ha nettstedets nonce eller `script-src` tillate samme adresse.

`/demo` er vårt eget testverktøy. Ikke lenk til den fra produktet eller hjelpen. Det er en oppdiktet nettside som kjører `k.js` med en valgfri ID og viser hva som sendes. Nettstedet må være lagt til med samme adresse som Tvinkle selv kjører på.

### Det som sendes

```json
{ "site": "ID", "type": "event", "url": "https://…", "name": "Booket time", "lead": true, "meta": { "avdeling": "Bergen" } }
```

`type` er `view` (med `title` og `referrer`), `event` eller `time` (med `seconds`). `phone`, `email` og `form` er navnene på det som telles av seg selv. De lagres med de samme navnene.

Eldre kode virker fortsatt: `data-nettsted`, `data-bare`, `data-kundevink*`, `data-hendelse`, `kundevink()` og treff med korte feltnavn (`n`, `k`, `u` og så videre). terminapp.no sender slike treff.

### Meta

Alle treff kan ha med korte, navngitte verdier. Koden fyller selv inn `placement` (delen av siden, som `footer nav`) og `button` (teksten på knappen som sendte skjemaet, aldri det som er skrevet i feltene). Eieren kan legge til egne:

```html
<a href="tel:22334455" data-site-meta-avdeling="Bergen">   <!-- på elementet eller noe rundt det -->
<body data-site-meta-sidetype="produkt">                   <!-- hele siden, også sidevisningen. Virker også på script-linjen -->
```

```js
window.siteEvent && siteEvent('Booket time', { lead: true, meta: { avdeling: 'Bergen' } });
```

`App\Tracking\Meta` rydder i navn og verdier og kaster det som ligner e-postadresser og telefonnumre. Verdiene lagres i `events.meta` og summeres i `daily_stats` som `navn=verdi`.

Kortet Land viser byene inne i hvert land (`SiteStats::cities()`). Dagssummene for dem ligger i `daily_stats` som `place`, med verdier som `NO/Bergen`. `city` har bare navnet på byen, og brukes av mandagsmailen og den offentlige siden.

Et filter på kundevink, hendelse eller meta velger både besøkene og hvilke kundevink som telles.

`App\Stats\Filter` er ett filter. «Er» står uten noe ekstra i adressen (`filter[page]=/priser`), de andre som `filter[page][not]`, `[contains]` og `[excludes]`. «Er ikke» betyr at det aldri skjedde i besøket. Søkeboksen (`resources/js/filter-bar.js`) henter forslag fra `/filter-values`.

Det en bruker velger å se på (periode, steg, sammenligning, nøkkeltall, graf og faner), ligger i `users.view_choices` og gjelder alle nettstedene. `remember.js` sender inn det som velges på siden, så en lenke utenfra endrer ingenting. `RemembersView` fyller inn det adressen ikke sier noe om, og det som står i adressen, vinner alltid. Egne datoer huskes bare ut dagen, og filtre aldri (`App\Support\ViewChoices`).

Innstillingene for et nettsted er delt i sider (`resources/views/sites/settings`), med menyen i `components/site-settings.blade.php`. Lenker til den gamle, samlede siden, som `/settings#share`, sendes videre til riktig side av `app.js`.

Under Innstillinger kan eieren velge hvilke handlinger som skal telle som kundevink.

## Kontoer

Siden Konto (`/account`) er for den som er logget inn: navn og passord. Siden Firma (`/company`) er for det alle på kontoen deler: firmanavn, fakturaopplysninger, whitelabel og kolleger. Inviterte har bare Konto.

Det finnes én type konto, med så mange nettsteder og kolleger man vil. Brukerne på kontoen ser og endrer alle nettstedene. Inviterte ser bare nettstedene de er invitert til, uten å kunne endre noe.

Et nettsted kan også deles med noen som har sin egen konto, eller som er gjest hos flere firmaer. Tilgangen står i `site_user`, og gjelder ved siden av `users.account_id`. En invitasjon (`site_invitations`) gir ingenting før den er godtatt. Den som inviterer, får samme svar uansett om adressen har en bruker, og ser aldri lenken: ellers kunne de svare for noen andre. En invitasjon kan besvares fra lista over nettsteder først når adressen er bekreftet (`users.email_confirmed_at`), for det første passordet kan være valgt fra en lenke som ble gitt videre. Bekreftet blir den av en lenke som bare går på e-post. Spør alltid `User::manages($site)` om noen kan endre noe, aldri bare om de har en konto.

Den som legger til et nettsted, velger selv om mandagsmailen skal komme til egen adresse.

Whitelabel er et tillegg (`accounts.white_label`, `Account::hasWhiteLabel()`). Med det får mandagsmailen, invitasjonene og dashbordet som deles, kontoens eget navn, logo og svaradresse. Uten står det Tvinkle, og svar på mandagsmailen går til `contact_email`. Det finnes ingen betaling i systemet: kunden spør fra siden Firma (`/company`), og vi fakturerer og slår det på. Oppgi e-postadressen til en som har innlogging på kontoen:

```sh
php artisan account:white-label kunde@example.com
php artisan account:white-label kunde@example.com --off   # logoen og svaradressen blir liggende
```

Den 1. i måneden, etter klokken 7, sender `invoices:send` en oversikt til `contact_email` over fakturaene vi skal lage: til hvem, for hva og hvor mye (`App\Reports\InvoiceOverview`). Prisene står i `config/product.php`, og avtalte priser bare i databasen (`invoice_plans`). Er det ingenting å fakturere eller følge opp, kommer det ingen e-post. Systemet fakturerer aldri selv.

Du styrer det fra `/admin`, «Kundekontoer» i menyen under navnet ditt. Siden er bare for brukere med `users.is_admin`, og alle andre får 404. Tilgangen gis bare med kommandoen:

```sh
php artisan user:admin deg@example.com         # --off tar den bort
php artisan invoices:send --preview            # vis neste oversikt uten å sende den
```

En konto kommer med når den er satt til «Faktureres». Alle får minst 21 dager gratis (`InvoicePlan::FREE_DAYS`), og den første fakturaen er for den første hele måneden etter det. Kontoer som skulle ha betalt, men som ingen har bestemt noe om, står under «Følg opp». «Gratis for alltid» er aldri med.

Mangler en betaling, skjer alt i to steg som velges for hånd (`Account::isUnpaid()`, `isClosed()`):

1. «Ikke betalt»: de som er på kontoen selv, ser en beskjed i dashbordet. Gjester merker ingenting.
2. «Stengt»: dashbordet og mandagsmailen stopper, men besøkene telles, og kontoen og innstillingene virker. Inviterte, delte lenker og den offentlige siden får en generell feilmelding (503), uten et ord om betaling (`ShowsOpenAccounts`).

Kolonnen `accounts.type` er fra da det fantes to typer, og leses ikke lenger.

Under Innstillinger kan eieren også lage en lenke som viser dashbordet uten innlogging, og slå den av igjen. Den offentlige siden er noe annet: den er av til eieren slår den på, og viser bare delene eieren har krysset av (`App\Stats\PublicParts`).

Lag den første kontoen med `php artisan account:create`. Åpen registrering er av til `REGISTRATION_OPEN=true`.

Så lenge registreringen er av, har forsiden en venteliste (`waiting_list`). Den som får en konto, tas av listen av seg selv. `contact_email` får en e-post for hver ny på listen. Går den ikke ut, er påmeldingen lagret likevel. Åpnes registreringen, forsvinner skjemaet, og da må delen om ventelisten i `getting-started/what-is-this.md` bort.

```sh
php artisan waiting-list                             # hvem som står der
php artisan waiting-list --remove=kunde@example.com   # når noen ber om å bli slettet
```

## Adresser

Alle adresser er på engelsk, også navnene etter spørsmålstegnet (`?period=4w&filter[page]=/priser`). De første dagene var de norske, og slike lenker ligger i e-poster, delte lenker og lagrede visninger. `App\Support\Address` oversetter dem. `MovedController` sender gamle stier videre, og `EnglishAddresses` gjør det samme med gamle ord i spørringen. Fjern aldri noe derfra. Dimensjonene heter det samme i adresser, kode og database.

## Engelske navn i koden

Alt som ikke er tekst brukeren leser, heter noe på engelsk: kolonner, lagrede verdier, hendelser vi lager selv, adresser, miljøvariabler, filer og ID-er på sidene. Kanal, enhet og handling lagres som `search`, `mobile` og `phone`, og `Format::value()` gir det norske ordet når de vises.

De eldre navnene står samlet i `App\Support\OlderNames`, og brukes bare til å forstå treff fra eldre sporingskode og gamle lenker.

## Flagg og ikoner

Flagg og logoer ligger i `public/icons`, med lisensene i `LICENSES.txt`. `App\Support\Symbol` velger riktig bilde, og et grått når noe er ukjent. Legg til et bilde der når `App\Tracking\UserAgent` lærer en ny nettleser.

## Sporing på våre egne sider

`<x-own-tracking />` legger sporingskoden på en åpen side. ID-en står i `config('product.own_site')` og er bare satt i produksjon, så lokale kjøringer, tester og skjermbilder sender ingenting. Bruk den aldri på sider bak innloggingen, delte lenker, kundenes offentlige statistikk eller adresser med en hemmelig kode.

Innlogging, registrering og påmelding til ventelisten telles av serveren når de lykkes (`App\Tracking\OwnSite`), og bare når sporingskoden fikk kjøre i nettleseren.

## Produksjon (UpCloud og Forge)

- Legg til `storage` under «Shared paths» før første deploy. Ellers forsvinner logoene til kontoene og stedsdataene ved hver deploy.
- Deploy-skript med «Zero-downtime deployments»:

  ```sh
  $CREATE_RELEASE()
  cd $FORGE_RELEASE_DIRECTORY
  mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
  $FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
  npm ci
  npm run build
  $FORGE_PHP artisan storage:link --force
  $FORGE_PHP artisan migrate --force
  $FORGE_PHP artisan optimize
  $ACTIVATE_RELEASE()
  ```

- Slå på Laravel Scheduler. Det trengs ingen køarbeider.
- updown.io varsler når en planlagt jobb stopper eller feiler. Hver jobb har sin egen sjekk av typen «pulse», og `App\Support\JobPulse` kaller adressen når jobben har gått bra, høyst hvert femte minutt. Blir det stille lenger enn perioden, varsler updown.io. Kallet har ingen opplysninger om kunder eller besøkende.

  | Linje i Forge | Hva | Periode i updown.io |
  | --- | --- | --- |
  | `UPDOWN_SCHEDULER_URL` | Scheduleren selv | 15 minutter |
  | `UPDOWN_HITS_URL` | `hits:process`, treffene | 15 minutter |
  | `UPDOWN_REPORTS_URL` | `reports:send`, mandagsmailen | 45 minutter |
  | `UPDOWN_STATS_URL` | `stats:maintain`, dagstallene | 150 minutter |
  | `UPDOWN_SEARCH_URL` | `search:fetch`, søkeord fra Google | 6 timer |
  | `UPDOWN_GEO_URL` | `geo:download`, stedsdata den 3. og 17. | 20 dager |
  | `UPDOWN_INVOICES_URL` | `invoices:send`, fakturaoversikten | 150 minutter |

  Adressene er hemmelige og skal bare ligge i Forge. Kjør `php artisan optimize` etterpå. En jobb uten linje overvåkes ikke.
- Lag den første kontoen med linjen under, i kommandofeltet i Forge eller over SSH. Den skriver ut en lenke der du velger passord. Legg til `--white-label` hvis kontoen skal ha det. `--type=agency` virker fortsatt og betyr det samme.

  ```sh
  php artisan account:create --company="Bedriften" --name="Navnet ditt" --email=deg@example.com
  ```

- Endringer i miljøfilen virker først etter en ny deploy, eller etter `php artisan optimize`.
- Hovedadressen er `tvinkle.com`. Opprett nettstedet med det domenet i Forge, og pek A-posten for `tvinkle.com` og `www` til serveren hos domeneleverandøren.
- La `www.tvinkle.com`, `tvinkle.no` og `www.tvinkle.no` videresende til `https://tvinkle.com` med 301. Sertifikatet må dekke alle adressene som videresender fra serveren.
- Sett `APP_ENV=production`, `APP_DEBUG=false` og `APP_URL=https://tvinkle.com`. `APP_URL` havner i sporingskoden kundene limer inn, så den bør være riktig før det første nettstedet legges til.
- E-post sendes med Mailgun i EU-regionen, med Laravels egen driver. Databehandleravtalen sier EU, så adressen står fast i `config/services.php`.
  1. Legg til `mg.tvinkle.com` som domene i Mailgun, med region EU. Regionen kan ikke endres etterpå. Et eget underdomene holder `tvinkle.com` ledig for en vanlig postkasse.
  2. Legg inn DNS-postene Mailgun viser (SPF, DKIM og MX). Hopp over CNAME-posten `email.mg`: den er bare til sporing av klikk og åpninger. Legg også inn `_dmarc.tvinkle.com` som TXT med `v=DMARC1; p=none;`.
  3. Lag en nøkkel under «Sending API keys» for domenet. Den kan bare sende e-post, og bare fra dette domenet. Legg den i Forge:

  ```sh
  MAIL_MAILER=mailgun
  MAIL_FROM_ADDRESS=rapport@tvinkle.com
  MAILGUN_DOMAIN=mg.tvinkle.com
  MAILGUN_SECRET=nøkkelen-fra-mailgun
  ```

  4. Kjør en deploy, så verdiene leses inn, og trykk «Send en test til meg» på siden Mandagsmail.

  Alle e-poster sendes med `o:tracking=no`, så lenkene går aldri gjennom Mailgun. Så lenge `MAIL_MAILER=log` eller nøkkelen mangler, sender `reports:send` ingenting og sier fra, i stedet for å merke rapportene som sendt.

- Databehandleravtalen (`/data-processing-agreement`) lister underleverandører, lagringstid, sikkerhetskopier og sikkerhetstiltak. Endres noe av dette, må avtalen, personvernsiden og hjelpen endres samtidig, og kundene varsles 30 dager før en ny underleverandør tas i bruk.
- Hent stedsdata med `php artisan geo:download`. Mangler filen, henter serveren den selv innen fem minutter. Senere hentes de automatisk den 3. og 17. hver måned. Uten filen vises sted som «Ukjent».
- Søkeord fra Google er skjult til `GOOGLE_CLIENT_ID` og `GOOGLE_CLIENT_SECRET` er satt. Lag dem i Google Cloud:
  1. Lag et prosjekt, og slå på «Google Search Console API».
  2. Sett opp «Google Auth Platform» med målgruppen «External». Hjemmeside: `https://tvinkle.com`. Personvern: `https://tvinkle.com/privacy`.
  3. Legg til tilgangen `https://www.googleapis.com/auth/webmasters.readonly` under «Data Access».
  4. Lag en OAuth-klient av typen «Web application» med videresending til `https://tvinkle.com/google/callback`.
  5. Publiser appen («In production»). Så lenge den står i «Testing», slutter tilkoblingene å virke etter sju dager.
  6. Se «Verification centre». Merkevaren må være godkjent. Lesetilgangen til Search Console regnes ikke som sensitiv (sjekket 1. januar 2027), så den trenger ingen egen godkjenning.
- Nginx logger IP-adresser som standard. Slå det av for sporingen:

  ```nginx
  # i http-blokken
  map $request_uri $log_request { default 1; ~^/(h|k\.js)(\?|$) 0; }
  # i server-blokken
  access_log /var/log/nginx/access.log combined if=$log_request;
  ```

  Kontroller loggen etter oppsett. I produksjon er `access_log off;` og `error_log /dev/null crit;` satt (`error_log off;` virker ikke). Feilloggen får ellers med IP-adressen når noe går galt, og avtalen og personvernsiden lover at den ikke lagres. Slås loggen på, må tekstene endres først.
- Sentry varsler oss om feil, og måler hvor lang tid en av ti sidevisninger tar. Den er av til adressen til prosjektet står i Forge, og bare et prosjekt i EU-regionen godtas:

  ```sh
  SENTRY_LARAVEL_DSN=adressen-fra-sentry
  LOG_STACK=single,sentry_logs
  ```

  `config/sentry.php` og `App\Support\ErrorReport` bestemmer hva som sendes: hvor i koden feilen skjedde, spørringer uten verdiene, og advarsler og feil fra loggen. IP-adresser, nettleseren, adressen som ble besøkt, skjemaer, e-postadresser og hvem som er logget inn, sendes ikke. `ErrorReportTest` leser det som ville blitt sendt. Treff til `/h` måles aldri, og Sentry brukes ikke i nettleseren. «Prevent Storing of IP Addresses» er slått på i prosjektet `tvinkle` under `webmaker-no`, og skal være det. Endres det som sendes, må avtalen, personvernsiden og hjelpen endres samtidig.
- Ikke sett en proxy eller et CDN foran `/h`. Da får alle besøkende samme adresse, og data går gjennom en tredjepart.

## Hjelpen

`/help` er åpen for alle og setter ingen informasjonskapsler. Teksten er norsk, men adressene er engelske: `/help/{emne}/{artikkel}`, og mappene og filene heter det samme som i adressen. En engelsk utgave kan senere ligge under `/en/help/` med de samme navnene. De gamle adressene under `/hjelp` sendes videre fra `resources/help/redirects.php`. Bytter en artikkel adresse, får den en linje der. Den skal alltid stemme med produktet: en endring i det brukeren ser eller gjør, oppdaterer artiklene og skjermbildene i samme commit.

- **Artiklene** er Markdown i `resources/help/nb/{emne}/{artikkel}.md`, med `title` og `summary` øverst. Emnene og rekkefølgen står i `resources/help/nb/index.php`. En ny artikkel må føres opp der.
- **I en artikkel:** `%name%` er produktnavnet, `%host%` er adressen produktet kjører på, `%contact%` er e-postadressen vår (`contact_email` i `config/product.php`), og `%days%` er antall dager enkeltbesøk lagres. Priser skrives aldri som tall: `%price-site%`, `%price-extra-site%`, `%price-white-label%` og `%free-visitors%` kommer fra `prices` i `config/product.php`, og `%price:10+white-label%` er hva ti nettsteder med whitelabel koster i måneden. `[tekst](help:emne/artikkel#del)` lenker til en annen artikkel, `![Beskrivelse](image:navn "Bildetekst")` viser et skjermbilde, `![Beskrivelse](drawing:navn)` viser en tegning, og `> **Merk:** …` blir en framhevet merknad. Hver overskrift slutter med et engelsk merke, `## Slå den av {#turn-off}`, som blir adressen til den delen av siden.
- **Skjermbildene** ligger i `public/images/help` og tas fra eksempeldataene:

  ```sh
  php artisan migrate:fresh --seed   # ferske eksempeldata
  npm run build
  npm run shots                      # alle bildene
  npm run shots -- dashboard sessions    # bare disse
  ```

  Lista over bilder står øverst i `tests/browser/help-shots.mjs`. Et nytt bilde er én ny linje der. Sett `CHROME_PATH` hvis Chrome ligger et uvanlig sted.
- **Tegningene** er SVG i `resources/help/art`. De settes rett inn i siden og bruker klassene nederst i `resources/css/help.css`, så de følger fargene.
- **Vilkår og personvern:** `/privacy`, `/terms` og `/data-processing-agreement` vises i den samme rammen, i menyen og i søket, men beholder adressene sine, fordi avtaler og Google peker dit. Teksten ligger i `resources/views/legal`, og navnene i `resources/help/nb/documents.php`. Hver overskrift har en engelsk `id`. Ikke endre en `id` som er i bruk.
- **Kunder av byråer med whitelabel** kommer til hjelpen med `?reader=client` i adressen. Da følger merket med i alle lenkene (`HelpForClients`), og prisene våre og lenkene til forsiden er borte.
- **Søket** leser `/help/search.json` i nettleseren (`resources/js/help.js`). Uten JavaScript svarer `/help/search`.
- **Søkemotorer:** `search` øverst i en artikkel er sidetittelen, skrevet i ordene folk søker med. Uten den brukes `title`. `summary` blir beskrivelsen i søketreffet. Hver side peker på én adresse under `APP_URL` (`canonical()`), så samme side på et annet domene ikke teller som en kopi. `/sitemap.xml` lages av emnelista, og `public/robots.txt` peker dit. Bildet som vises når en lenke deles, er `public/images/share.png` for hjelpen og `public/images/share-home.png` for forsiden og de andre åpne sidene. De tas av `npm run shots -- ../share ../share-home`. Discord og andre husker bildet lenge, så et nytt utseende bør få et nytt filnavn. Ikke endre adressen til en artikkel uten å sende den gamle videre.
- **Et nytt språk** er en ny mappe ved siden av `nb`, og et eget `App\Help\Library` med den mappen som rot.
- `HelpTest` åpner hver artikkel og feiler når en lenke, et anker, et skjermbilde eller en tegning mangler, og når en artikkel viser eldre navn i koden.
- Ikke skriv at samtykke ikke trengs. Det som står om regler, skal ha lenke til Nkom, Datatilsynet eller Lovdata.

## Laravel Boost

Prosjektet bruker [Laravel Boost](https://laravel.com/docs/boost). Retningslinjene ligger i `CLAUDE.md`, ferdighetene i `.claude/skills` og MCP-tjeneren i `.mcp.json`. De oppdateres ved `composer update`, eller med `php artisan boost:update`. Boost er bare med under utvikling.

## Tester

```sh
php artisan test     # trenger databasen analytics_test
npm test             # sporingskoden i Chrome. Sett CHROME_PATH hvis Chrome ligger et uvanlig sted
vendor/bin/pint --test
```
