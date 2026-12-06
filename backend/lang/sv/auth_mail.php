<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hej :name,',
    'verify_subject' => 'Bekräfta din e-postadress',
    'verify_preheader' => 'Din bekräftelsekod för PetPrep',
    'verify_intro' => 'Ange den här koden i PetPrep-appen för att bekräfta din e-postadress:',
    'reset_subject' => 'Återställ ditt PetPrep-lösenord',
    'reset_preheader' => 'Din kod för ett nytt lösenord',
    'reset_intro' => 'Vi har fått en begäran om att återställa lösenordet till ditt PetPrep-konto. Ange den här koden i appen för att välja ett nytt lösenord:',
    'code_label' => 'Din kod',
    'valid_minutes' => 'Koden gäller i :minutes minuter.',
    'valid_hours' => 'Koden gäller i :hours timmar.',
    'verify_ignore' => 'Om du inte har skapat ett PetPrep-konto kan du bortse från det här mejlet.',
    'reset_ignore' => 'Om du inte har bett om ett nytt lösenord kan du bortse från det här mejlet. Ditt lösenord förblir detsamma.',
    'never_share' => 'PetPrep kommer aldrig att be dig om den här koden. Dela den inte med någon.',
    'signoff' => 'Hälsningar, PetPrep-teamet',
    'footer' => 'Du får det här mejlet eftersom adressen hör till ett PetPrep-föräldrakonto.',
];
