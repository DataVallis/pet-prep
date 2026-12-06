<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Pozdrav, :name,',
    'verify_subject' => 'Potvrdite svoju adresu e-pošte',
    'verify_preheader' => 'Vaš PetPrep kod za potvrdu',
    'verify_intro' => 'Upišite ovaj kod u aplikaciju PetPrep kako biste potvrdili svoju adresu e-pošte:',
    'reset_subject' => 'Ponovno postavljanje lozinke za PetPrep',
    'reset_preheader' => 'Vaš kod za novu lozinku',
    'reset_intro' => 'Primili smo zahtjev za ponovno postavljanje lozinke vašeg PetPrep računa. Upišite ovaj kod u aplikaciju i odaberite novu lozinku:',
    'code_label' => 'Vaš kod',
    'valid_minutes' => 'Kod vrijedi :minutes minuta.',
    'valid_hours' => 'Kod vrijedi :hours sata.',
    'verify_ignore' => 'Ako niste otvorili PetPrep račun, zanemarite ovu poruku.',
    'reset_ignore' => 'Ako niste zatražili novu lozinku, zanemarite ovu poruku. Vaša lozinka ostaje ista.',
    'never_share' => 'PetPrep vas nikada neće tražiti ovaj kod. Nemojte ga nikome davati.',
    'signoff' => 'Vaš PetPrep tim',
    'footer' => 'Ovu poruku primate jer ova adresa pripada roditeljskom PetPrep računu.',
];
