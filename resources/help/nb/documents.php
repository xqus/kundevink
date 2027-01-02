<?php

/*
 * Our own terms and privacy pages, in the order they are shown in the menu of the help section.
 * The key is the address and the name of the view in resources/views/legal.
 * `title` is the name in the menu, `heading` the top of the page, `search` the page title and
 * `summary` what search results show. The texts are agreements, so only the owner of the product changes them.
 */
return [
    'privacy' => [
        'route' => 'privacy',
        'title' => 'Personvern',
        'heading' => 'Slik behandler vi besøksdata',
        'search' => 'Personvern: slik behandler vi besøksdata',
        'summary' => 'Hva %name% leser og lagrer, hvor lenge, og hvem som får opplysningene.',
    ],
    'terms' => [
        'route' => 'terms',
        'title' => 'Vilkår',
        'heading' => 'Vilkår for %name%',
        'search' => 'Vilkår',
        'summary' => 'Avtalen mellom deg som har konto, og oss som leverer %name%.',
    ],
    'data-processing-agreement' => [
        'route' => 'dpa',
        'title' => 'Databehandleravtale',
        'heading' => 'Databehandleravtale for %name%',
        'search' => 'Databehandleravtale',
        'summary' => 'Hva vi behandler for deg, hvilke underleverandører vi bruker, og hvordan opplysningene er sikret.',
    ],
];
