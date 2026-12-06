<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Olá, :name,',
    'verify_subject' => 'Confirme o seu endereço de e-mail',
    'verify_preheader' => 'O seu código de confirmação PetPrep',
    'verify_intro' => 'Introduza este código na app PetPrep para confirmar o seu endereço de e-mail:',
    'reset_subject' => 'Redefina a sua palavra-passe do PetPrep',
    'reset_preheader' => 'O seu código para uma nova palavra-passe',
    'reset_intro' => 'Recebemos um pedido para redefinir a palavra-passe da sua conta PetPrep. Introduza este código na app para escolher uma nova palavra-passe:',
    'code_label' => 'O seu código',
    'valid_minutes' => 'O código é válido durante :minutes minutos.',
    'valid_hours' => 'O código é válido durante :hours horas.',
    'verify_ignore' => 'Se não criou uma conta PetPrep, pode ignorar este e-mail.',
    'reset_ignore' => 'Se não pediu uma nova palavra-passe, ignore este e-mail. A sua palavra-passe mantém-se.',
    'never_share' => 'O PetPrep nunca lhe pedirá este código. Não o partilhe com ninguém.',
    'signoff' => 'A equipa PetPrep',
    'footer' => 'Recebe este e-mail porque este endereço pertence a uma conta de pai/mãe no PetPrep.',
];
