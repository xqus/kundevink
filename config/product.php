<?php

// The KUNDEVINK_ names are from before, and work until the server uses the new ones.
return [
    // For example data, and as a guard when there are no sites. Each site has its own time zone.
    'timezone' => 'Europe/Oslo',

    // Raw visits and events are deleted after this many days. Daily totals are kept.
    'retention_days' => 90,

    // A new visit starts after this many minutes without activity.
    'visit_timeout_minutes' => 30,

    // Let anyone create an account from the landing page.
    'registration' => (bool) env('REGISTRATION_OPEN', env('KUNDEVINK_REGISTRATION', false)),

    // The site that counts visits to our own public pages. Off outside production, so tests never reach the real numbers.
    'own_site' => env('OWN_SITE_ID', env('KUNDEVINK_OWN_SITE', env('APP_ENV') === 'production' ? 'cela7hxpo2cn' : null)),

    // Our contact address everywhere: footer, landing page, privacy page, terms and help. Change it only here. Borrowed from Webmaker for now.
    'contact_email' => env('CONTACT_EMAIL') ?: env('KUNDEVINK_CONTACT_EMAIL') ?: 'hei@webmaker.no',

    // The company customers make the agreement with. The terms are hidden until the name is set.
    'provider' => [
        'name' => 'Webmaker Audun Oddekalv',
        'number' => '931 842 552',
    ],

    // Kroner per month on the landing page. The price section is hidden until both are decided.
    'prices' => [
        'site' => null,
        'white_label' => null,
    ],

    // City database in MaxMind format. Places are left blank when the file is missing.
    'geo_database' => env('GEO_DATABASE', env('KUNDEVINK_GEO_DATABASE', storage_path('app/geo/city.mmdb'))),
];
