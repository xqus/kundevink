<?php

return [
    'required' => 'Fyll ut :attribute.',
    'email' => 'Skriv en gyldig e-postadresse, for eksempel post@eksempel.no.',
    'unique' => 'Denne adressen er allerede i bruk.',
    'max' => [
        'string' => ':Attribute kan ha høyst :max tegn.',
        'file' => 'Filen kan være på høyst :max kB.',
        'numeric' => ':Attribute kan være høyst :max.',
        'array' => ':Attribute kan ha høyst :max elementer.',
    ],
    'min' => [
        'string' => ':Attribute må ha minst :min tegn.',
        'file' => 'Filen må være på minst :min kB.',
        'numeric' => ':Attribute må være minst :min.',
        'array' => ':Attribute må ha minst :min elementer.',
    ],
    'in' => 'Velg et av alternativene.',
    'boolean' => 'Velg ja eller nei.',
    'string' => ':Attribute må være tekst.',
    'image' => 'Velg en bildefil.',
    'mimes' => 'Filen må være av typen :values.',
    'dimensions' => 'Bildet er for stort. Bruk høyst 3000 × 3000 punkter.',
    'uploaded' => 'Filen ble ikke lastet opp. Den kan være for stor.',
    'current_password' => 'Passordet stemmer ikke.',
    'regex' => ':Attribute er ikke gyldig.',
    'custom' => [
        'domain' => ['regex' => 'Skriv bare nettadressen, for eksempel eksempel.no.', 'required' => 'Skriv nettadressen, for eksempel eksempel.no.'],
    ],
    'attributes' => [
        'name' => 'navn',
        'invite_name' => 'navn',
        'company' => 'navn på bedriften',
        'email' => 'e-post',
        'password' => 'passord',
        'current_password' => 'passordet du har nå',
        'domain' => 'nettadresse',
        'reply_to' => 'svaradresse',
        'logo' => 'logo',
        'type' => 'type konto',
    ],
];
