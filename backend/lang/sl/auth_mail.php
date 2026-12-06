<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Pozdravljeni, :name,',
    'verify_subject' => 'Potrdite svoj e-poštni naslov',
    'verify_preheader' => 'Vaša potrditvena koda za PetPrep',
    'verify_intro' => 'To kodo vpišite v aplikacijo PetPrep, da potrdite svoj e-poštni naslov:',
    'reset_subject' => 'Ponastavitev gesla za PetPrep',
    'reset_preheader' => 'Vaša koda za novo geslo',
    'reset_intro' => 'Prejeli smo prošnjo za ponastavitev gesla vašega računa PetPrep. To kodo vpišite v aplikacijo in izberite novo geslo:',
    'code_label' => 'Vaša koda',
    'valid_minutes' => 'Koda velja :minutes minut.',
    'valid_hours' => 'Koda velja :hours ur.',
    'verify_ignore' => 'Če niste ustvarili računa PetPrep, to sporočilo prezrite.',
    'reset_ignore' => 'Če niste zahtevali novega gesla, to sporočilo prezrite. Vaše geslo ostane enako.',
    'never_share' => 'PetPrep vas nikoli ne bo prosil za to kodo. Ne delite je z nikomer.',
    'signoff' => 'Vaša ekipa PetPrep',
    'footer' => 'To sporočilo ste prejeli, ker ta naslov pripada starševskemu računu PetPrep.',
];
