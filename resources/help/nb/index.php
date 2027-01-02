<?php

/*
 * The sections of the help section, in the order they are shown.
 * Each article is a Markdown file: resources/help/nb/{section}/{article}.md.
 * `art` is a drawing in resources/help/art.
 */
return [
    'getting-started' => [
        'title' => 'Kom i gang',
        'summary' => 'Fra kodelinje til de første tallene.',
        'art' => 'topic-start',
        'articles' => ['what-is-this', 'pricing', 'install', 'site-builders', 'check-it-works', 'glossary'],
    ],
    'dashboard' => [
        'title' => 'Dashbordet',
        'summary' => 'Hva tallene betyr, og hvordan du graver i dem.',
        'art' => 'topic-dashboard',
        'articles' => ['overview', 'key-figures', 'period-and-comparison', 'filters-and-views', 'pages', 'sources-and-campaigns', 'search-terms', 'places-and-devices', 'live', 'sessions'],
    ],
    'events' => [
        'title' => 'Kundevink og hendelser',
        'summary' => 'Tell henvendelsene, og alt annet du vil vite om.',
        'art' => 'topic-events',
        'articles' => ['what-is-a-lead', 'counted-automatically', 'goals', 'funnels', 'mark-your-own', 'javascript', 'meta', 'inside-a-lead', 'choose-what-counts'],
    ],
    'weekly-report' => [
        'title' => 'Mandagsmailen',
        'summary' => 'Uka som gikk, på vanlig norsk.',
        'art' => 'topic-weekly-report',
        'articles' => ['how-it-works', 'recipients'],
    ],
    'sharing' => [
        'title' => 'Deling og konto',
        'summary' => 'Gi andre innsyn, og hold orden på flere nettsteder.',
        'art' => 'topic-sharing',
        'articles' => ['share-link', 'invite', 'shared-with-you', 'public-statistics', 'multiple-sites', 'account', 'company'],
    ],
    'agencies' => [
        'title' => 'For webbyråer',
        'summary' => 'Legg til kolleger, hold orden på kundenes nettsteder, og gi kundene tilgang, også i byråets eget navn.',
        'art' => 'topic-agencies',
        'articles' => ['getting-started', 'control-panel', 'colleagues', 'client-sites', 'name-and-logo', 'client-access'],
    ],
    'counting-visits' => [
        'title' => 'Slik telles besøk',
        'summary' => 'Hvordan nettstatistikk virker, og hvorfor to verktøy aldri viser samme tall.',
        'art' => 'topic-counting',
        'articles' => ['how-web-analytics-works', 'visitors-visits-page-views', 'cookieless', 'visitor-code', 'why-numbers-differ', 'bots', 'ad-blockers', 'referrers-and-utm', 'location-accuracy'],
    ],
    'privacy' => [
        'title' => 'Personvern og regler',
        'summary' => 'GDPR, ekomloven og samtykke, forklart for deg som har en nettside.',
        'art' => 'topic-privacy',
        'articles' => ['what-we-collect', 'gdpr', 'cookie-rules', 'consent', 'privacy-policy', 'roles', 'data-location'],
    ],
    'protect-yourself' => [
        'title' => 'Beskytt deg på nett',
        'summary' => 'For deg som besøker nettsider og vil bli sporet mindre.',
        'art' => 'topic-protect',
        'articles' => ['how-you-are-tracked', 'browser', 'blocking-and-vpn', 'opt-out', 'your-rights', 'secure-your-accounts'],
    ],
    'troubleshooting' => [
        'title' => 'Feilsøking',
        'summary' => 'Når tallene mangler eller ser rare ut.',
        'art' => 'topic-troubleshooting',
        'articles' => ['no-visits', 'missing-leads', 'csp', 'logins-and-apps', 'own-visits', 'report-not-received'],
    ],
];
