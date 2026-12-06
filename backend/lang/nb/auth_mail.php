<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hei :name,',
    'verify_subject' => 'Bekreft e-postadressen din',
    'verify_preheader' => 'Din PetPrep-bekreftelseskode',
    'verify_intro' => 'Skriv inn denne koden i PetPrep-appen for å bekrefte e-postadressen din:',
    'reset_subject' => 'Tilbakestill PetPrep-passordet ditt',
    'reset_preheader' => 'Koden din for et nytt passord',
    'reset_intro' => 'Vi har mottatt en forespørsel om å tilbakestille passordet til PetPrep-kontoen din. Skriv inn denne koden i appen for å velge et nytt passord:',
    'code_label' => 'Koden din',
    'valid_minutes' => 'Koden er gyldig i :minutes minutter.',
    'valid_hours' => 'Koden er gyldig i :hours timer.',
    'verify_ignore' => 'Hvis du ikke har opprettet en PetPrep-konto, kan du se bort fra denne e-posten.',
    'reset_ignore' => 'Hvis du ikke har bedt om et nytt passord, kan du se bort fra denne e-posten. Passordet ditt forblir det samme.',
    'never_share' => 'PetPrep vil aldri be deg om denne koden. Ikke del den med noen.',
    'signoff' => 'Hilsen PetPrep-teamet',
    'footer' => 'Du får denne e-posten fordi adressen tilhører en PetPrep-foreldrekonto.',
];
