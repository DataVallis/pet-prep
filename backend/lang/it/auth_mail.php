<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Ciao :name,',
    'verify_subject' => 'Conferma il tuo indirizzo e-mail',
    'verify_preheader' => 'Il tuo codice di conferma PetPrep',
    'verify_intro' => 'Inserisci questo codice nell\'app PetPrep per confermare il tuo indirizzo e-mail:',
    'reset_subject' => 'Reimposta la password di PetPrep',
    'reset_preheader' => 'Il tuo codice per una nuova password',
    'reset_intro' => 'Abbiamo ricevuto una richiesta di reimpostare la password del tuo account PetPrep. Inserisci questo codice nell\'app per scegliere una nuova password:',
    'code_label' => 'Il tuo codice',
    'valid_minutes' => 'Il codice è valido per :minutes minuti.',
    'valid_hours' => 'Il codice è valido per :hours ore.',
    'verify_ignore' => 'Se non hai creato un account PetPrep, puoi ignorare questa e-mail.',
    'reset_ignore' => 'Se non hai chiesto una nuova password, ignora questa e-mail. La tua password resta invariata.',
    'never_share' => 'PetPrep non ti chiederà mai questo codice. Non condividerlo con nessuno.',
    'signoff' => 'Il team PetPrep',
    'footer' => 'Ricevi questa e-mail perché questo indirizzo appartiene a un account genitore PetPrep.',
];
