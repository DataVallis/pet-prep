<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hej :name,',
    'verify_subject' => 'Bekræft din e-mailadresse',
    'verify_preheader' => 'Din PetPrep-bekræftelseskode',
    'verify_intro' => 'Indtast denne kode i PetPrep-appen for at bekræfte din e-mailadresse:',
    'reset_subject' => 'Nulstil din PetPrep-adgangskode',
    'reset_preheader' => 'Din kode til en ny adgangskode',
    'reset_intro' => 'Vi har modtaget en anmodning om at nulstille adgangskoden til din PetPrep-konto. Indtast denne kode i appen for at vælge en ny adgangskode:',
    'code_label' => 'Din kode',
    'valid_minutes' => 'Koden er gyldig i :minutes minutter.',
    'valid_hours' => 'Koden er gyldig i :hours timer.',
    'verify_ignore' => 'Hvis du ikke har oprettet en PetPrep-konto, kan du ignorere denne e-mail.',
    'reset_ignore' => 'Hvis du ikke har bedt om en ny adgangskode, så ignorer denne e-mail. Din adgangskode forbliver den samme.',
    'never_share' => 'PetPrep vil aldrig bede dig om denne kode. Del den ikke med nogen.',
    'signoff' => 'Dit PetPrep-team',
    'footer' => 'Du modtager denne e-mail, fordi adressen hører til en PetPrep-forældrekonto.',
];
