<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hallo :name,',
    'verify_subject' => 'Bestätigen Sie Ihre E-Mail-Adresse',
    'verify_preheader' => 'Ihr PetPrep-Bestätigungscode',
    'verify_intro' => 'Geben Sie diesen Code in der PetPrep-App ein, um Ihre E-Mail-Adresse zu bestätigen:',
    'reset_subject' => 'Setzen Sie Ihr PetPrep-Passwort zurück',
    'reset_preheader' => 'Ihr Code für ein neues Passwort',
    'reset_intro' => 'Wir haben eine Anfrage erhalten, das Passwort Ihres PetPrep-Kontos zurückzusetzen. Geben Sie diesen Code in der App ein, um ein neues Passwort zu wählen:',
    'code_label' => 'Ihr Code',
    'valid_minutes' => 'Der Code ist :minutes Minuten gültig.',
    'valid_hours' => 'Der Code ist :hours Stunden gültig.',
    'verify_ignore' => 'Wenn Sie kein PetPrep-Konto erstellt haben, können Sie diese E-Mail ignorieren.',
    'reset_ignore' => 'Wenn Sie kein neues Passwort angefordert haben, ignorieren Sie diese E-Mail. Ihr Passwort bleibt unverändert.',
    'never_share' => 'PetPrep wird Sie nie nach diesem Code fragen. Geben Sie ihn an niemanden weiter.',
    'signoff' => 'Ihr PetPrep-Team',
    'footer' => 'Sie erhalten diese E-Mail, weil diese Adresse zu einem PetPrep-Elternkonto gehört.',
];
