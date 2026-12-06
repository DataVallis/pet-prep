<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Dobrý den, :name,',
    'verify_subject' => 'Potvrďte svou e-mailovou adresu',
    'verify_preheader' => 'Váš potvrzovací kód PetPrep',
    'verify_intro' => 'Zadejte tento kód v aplikaci PetPrep a potvrďte tak svou e-mailovou adresu:',
    'reset_subject' => 'Obnovení hesla k PetPrep',
    'reset_preheader' => 'Váš kód pro nové heslo',
    'reset_intro' => 'Obdrželi jsme žádost o obnovení hesla k vašemu účtu PetPrep. Zadejte tento kód v aplikaci a zvolte nové heslo:',
    'code_label' => 'Váš kód',
    'valid_minutes' => 'Kód platí :minutes minut.',
    'valid_hours' => 'Kód platí :hours hodin.',
    'verify_ignore' => 'Pokud jste si účet PetPrep nezaložili, můžete tento e-mail ignorovat.',
    'reset_ignore' => 'Pokud jste o nové heslo nežádali, tento e-mail ignorujte. Vaše heslo zůstává stejné.',
    'never_share' => 'PetPrep vás o tento kód nikdy nepožádá. Nikomu ho nesdělujte.',
    'signoff' => 'Váš tým PetPrep',
    'footer' => 'Tento e-mail dostáváte, protože tato adresa patří k rodičovskému účtu PetPrep.',
];
