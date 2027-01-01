<?php

/*
 * The sections of the help section, in the order they are shown.
 * Each article is a Markdown file: resources/help/nb/{section}/{article}.md.
 * `art` is a drawing in resources/help/art.
 */
return [
    'kom-i-gang' => [
        'title' => 'Kom i gang',
        'summary' => 'Fra kodelinje til de første tallene.',
        'art' => 'emne-start',
        'articles' => ['hva-er-dette', 'legg-inn-koden', 'nettsidebyggere', 'sjekk-at-det-virker', 'ordliste'],
    ],
    'dashbordet' => [
        'title' => 'Dashbordet',
        'summary' => 'Hva tallene betyr, og hvordan du graver i dem.',
        'art' => 'emne-dashbord',
        'articles' => ['oversikt', 'nokkeltall', 'periode-og-sammenligning', 'filtre-og-visninger', 'sider', 'kilder-og-kampanjer', 'sokeord', 'steder-og-enheter', 'akkurat-na', 'okter'],
    ],
    'kundevink' => [
        'title' => 'Kundevink og hendelser',
        'summary' => 'Tell henvendelsene, og alt annet du vil vite om.',
        'art' => 'emne-kundevink',
        'articles' => ['hva-er-et-kundevink', 'telles-av-seg-selv', 'merk-egne', 'fra-javascript', 'meta', 'inne-i-et-kundevink', 'velg-hva-som-teller'],
    ],
    'mandagsmailen' => [
        'title' => 'Mandagsmailen',
        'summary' => 'Uka som gikk, på vanlig norsk.',
        'art' => 'emne-mandagsmail',
        'articles' => ['slik-virker-den', 'mottakere'],
    ],
    'deling' => [
        'title' => 'Deling og konto',
        'summary' => 'Gi andre innsyn, og hold orden på flere nettsteder.',
        'art' => 'emne-deling',
        'articles' => ['del-med-lenke', 'inviter-noen', 'offentlig-statistikk', 'flere-nettsteder', 'kontoen-din'],
    ],
    'byra' => [
        'title' => 'For webbyråer',
        'summary' => 'Legg til kolleger, hold orden på kundenes nettsteder, og gi kundene tilgang i byråets navn.',
        'art' => 'emne-byra',
        'articles' => ['kom-i-gang', 'kontrollpanelet', 'kolleger', 'kundenes-nettsteder', 'navn-og-logo', 'gi-kunden-tilgang'],
    ],
    'telling' => [
        'title' => 'Slik telles besøk',
        'summary' => 'Hvordan nettstatistikk virker, og hvorfor to verktøy aldri viser samme tall.',
        'art' => 'emne-telling',
        'articles' => ['slik-virker-nettstatistikk', 'besokende-besok-sidevisninger', 'uten-informasjonskapsler', 'hvorfor-tallene-er-ulike', 'roboter', 'reklameblokkere', 'henvisere-og-kampanjemerking', 'hvor-noyaktig-er-sted'],
    ],
    'personvern' => [
        'title' => 'Personvern og regler',
        'summary' => 'GDPR, ekomloven og samtykke, forklart for deg som har en nettside.',
        'art' => 'emne-personvern',
        'articles' => ['hva-vi-leser-og-lagrer', 'gdpr-kort-fortalt', 'ekomloven-og-informasjonskapsler', 'samtykke', 'personvernerklaeringen', 'roller-og-ansvar', 'hvor-dataene-ligger'],
    ],
    'beskytt-deg' => [
        'title' => 'Beskytt deg på nett',
        'summary' => 'For deg som besøker nettsider og vil bli sporet mindre.',
        'art' => 'emne-beskytt',
        'articles' => ['slik-blir-du-sporet', 'nettleseren', 'blokkering-og-vpn', 'slipp-a-bli-talt', 'rettighetene-dine', 'sikre-kontoene-dine'],
    ],
    'feilsoking' => [
        'title' => 'Feilsøking',
        'summary' => 'Når tallene mangler eller ser rare ut.',
        'art' => 'emne-feilsoking',
        'articles' => ['ingen-besok', 'kundevink-mangler', 'sikkerhetsregler-csp', 'innlogging-og-apper', 'egne-besok', 'mandagsmailen-kom-ikke'],
    ],
];
