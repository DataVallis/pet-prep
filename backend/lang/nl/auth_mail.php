<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hallo :name,',
    'verify_subject' => 'Bevestig je e-mailadres',
    'verify_preheader' => 'Je PetPrep-bevestigingscode',
    'verify_intro' => 'Voer deze code in de PetPrep-app in om je e-mailadres te bevestigen:',
    'reset_subject' => 'Stel je PetPrep-wachtwoord opnieuw in',
    'reset_preheader' => 'Je code voor een nieuw wachtwoord',
    'reset_intro' => 'We hebben een verzoek ontvangen om het wachtwoord van je PetPrep-account opnieuw in te stellen. Voer deze code in de app in om een nieuw wachtwoord te kiezen:',
    'code_label' => 'Je code',
    'valid_minutes' => 'De code is :minutes minuten geldig.',
    'valid_hours' => 'De code is :hours uur geldig.',
    'verify_ignore' => 'Heb je geen PetPrep-account aangemaakt? Dan kun je deze e-mail negeren.',
    'reset_ignore' => 'Heb je geen nieuw wachtwoord aangevraagd? Negeer deze e-mail dan. Je wachtwoord blijft hetzelfde.',
    'never_share' => 'PetPrep zal je nooit om deze code vragen. Deel hem met niemand.',
    'signoff' => 'Het PetPrep-team',
    'footer' => 'Je ontvangt deze e-mail omdat dit adres bij een PetPrep-ouderaccount hoort.',
];
