<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Fin de la semana de prueba',
    'days_label' => 'Días en que tu hijo o hija cuidó de la mascota',
    'opt_out' => 'No me enviéis más recordatorios',
    'trial_ending' => [
        'subject' => 'la semana gratis termina pronto',
        'first' => 'La semana gratis con la mascota está a punto de terminar. Es un buen momento para ver juntos cómo ha ido.',
        'second' => 'Cuando termine la semana, la mascota se dormirá y no podrá pasarle nada malo. El informe de la primera semana te espera en la app PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'la semana gratis ha terminado',
        'first' => 'La semana gratis ha terminado. La mascota duerme, está a salvo y mientras duerme no necesita cuidados.',
        'second' => 'El informe de la semana te espera en la app PetPrep. Vedlo juntos: qué fue fácil, qué fue difícil y quién se acordó de la mascota por la mañana. Allí decides también si queréis continuar.',
    ],
    'child_inactive' => [
        'subject' => 'nadie ha cuidado de la mascota en 24 horas',
        'first' => 'Ningún niño ha cuidado de la mascota en las últimas 24 horas.',
        'second' => 'Si sigue así, la mascota irá pronto al refugio virtual y el reto terminará. Recuérdale a tu hijo o hija que abra la app. Si estáis de viaje o está enfermo, activa la pausa en la zona de padres de la app.',
    ],
    'certificate' => [
        'subject' => 'reto completado, el certificado está listo',
        'first' => 'El reto está completado y tu hijo o hija ha conseguido el Certificado de Responsabilidad. ¡Enhorabuena a los dos!',
        'second' => 'Abre la app PetPrep, escribe los nombres y guarda o imprime el certificado. Allí está también el informe con la puntuación de cuidado.',
    ],
    'report' => [
        'subject' => 'reto terminado, el informe está listo',
        'first' => 'El reto ha terminado. Esta vez no ha bastado para el certificado, pero el informe muestra con claridad qué fue bien y qué no.',
        'second' => 'Abre el informe en la app PetPrep y vedlo juntos. Es una buena base para hablar de una mascota de verdad.',
    ],
    'game_over' => [
        'subject' => 'la mascota ha ido al refugio virtual',
        'first' => 'La mascota ha ido al refugio virtual porque pasó demasiado tiempo sin los cuidados esenciales. El reto ha terminado.',
        'second' => 'Ningún animal real ha sufrido, y PetPrep sirve justamente para descubrirlo ahora. El informe te espera en la app; hablad con calma de lo que ha pasado.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Recordatorios por correo',
        'text' => 'Te enviamos correos breves sobre la mascota de tu hijo o hija: cuando termina la semana gratis, cuando nadie cuida de la mascota y cuando el reto está completado.',
        'turn_off' => 'Desactivar los recordatorios',
        'off_title' => 'Los recordatorios están desactivados',
        'off_text' => 'No te enviaremos más estos correos. Seguirás recibiendo los códigos para entrar en tu cuenta.',
        'turn_on' => 'Volver a activarlos',
    ],
];
