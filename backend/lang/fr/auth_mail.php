<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Bonjour :name,',
    'verify_subject' => 'Confirmez votre adresse e-mail',
    'verify_preheader' => 'Votre code de confirmation PetPrep',
    'verify_intro' => 'Saisissez ce code dans l\'application PetPrep pour confirmer votre adresse e-mail :',
    'reset_subject' => 'Réinitialisez votre mot de passe PetPrep',
    'reset_preheader' => 'Votre code pour un nouveau mot de passe',
    'reset_intro' => 'Nous avons reçu une demande de réinitialisation du mot de passe de votre compte PetPrep. Saisissez ce code dans l\'application pour choisir un nouveau mot de passe :',
    'code_label' => 'Votre code',
    'valid_minutes' => 'Le code est valable :minutes minutes.',
    'valid_hours' => 'Le code est valable :hours heures.',
    'verify_ignore' => 'Si vous n\'avez pas créé de compte PetPrep, vous pouvez ignorer cet e-mail.',
    'reset_ignore' => 'Si vous n\'avez pas demandé de nouveau mot de passe, ignorez cet e-mail. Votre mot de passe reste inchangé.',
    'never_share' => 'PetPrep ne vous demandera jamais ce code. Ne le communiquez à personne.',
    'signoff' => 'L\'équipe PetPrep',
    'footer' => 'Vous recevez cet e-mail car cette adresse est liée à un compte parent PetPrep.',
];
