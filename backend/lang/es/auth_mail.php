<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hola, :name:',
    'verify_subject' => 'Confirma tu dirección de correo electrónico',
    'verify_preheader' => 'Tu código de confirmación de PetPrep',
    'verify_intro' => 'Introduce este código en la app PetPrep para confirmar tu dirección de correo electrónico:',
    'reset_subject' => 'Restablece tu contraseña de PetPrep',
    'reset_preheader' => 'Tu código para una nueva contraseña',
    'reset_intro' => 'Hemos recibido una solicitud para restablecer la contraseña de tu cuenta de PetPrep. Introduce este código en la app para elegir una contraseña nueva:',
    'code_label' => 'Tu código',
    'valid_minutes' => 'El código es válido durante :minutes minutos.',
    'valid_hours' => 'El código es válido durante :hours horas.',
    'verify_ignore' => 'Si no has creado una cuenta de PetPrep, puedes ignorar este correo.',
    'reset_ignore' => 'Si no has pedido una contraseña nueva, ignora este correo. Tu contraseña no cambia.',
    'never_share' => 'PetPrep nunca te pedirá este código. No lo compartas con nadie.',
    'signoff' => 'El equipo de PetPrep',
    'footer' => 'Recibes este correo porque esta dirección pertenece a una cuenta de padre o madre en PetPrep.',
];
