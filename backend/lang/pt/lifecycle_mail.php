<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Fim da semana experimental',
    'days_label' => 'Dias em que a criança cuidou do animal',
    'opt_out' => 'Não me enviem mais lembretes',
    'trial_ending' => [
        'subject' => 'a semana grátis está a terminar',
        'first' => 'A semana grátis com o animal está quase a terminar. É um bom momento para verem juntos como correu.',
        'second' => 'Quando a semana terminar, o animal adormece e nada de mal lhe pode acontecer. O relatório da primeira semana está à sua espera na aplicação PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'a semana grátis terminou',
        'first' => 'A semana grátis terminou. O animal está a dormir, em segurança, e enquanto dorme não precisa de cuidados.',
        'second' => 'O relatório da semana está à sua espera na aplicação PetPrep. Vejam-no juntos: o que foi fácil, o que foi difícil e quem se lembrou do animal de manhã. É também aí que decide se querem continuar.',
    ],
    'child_inactive' => [
        'subject' => 'há 24 horas que ninguém cuida do animal',
        'first' => 'Há 24 horas que nenhuma criança cuida do animal.',
        'second' => 'Se continuar assim, o animal irá em breve para o abrigo virtual e o desafio terminará. Lembre a criança de abrir a aplicação. Se estiverem em viagem ou a criança estiver doente, ative a pausa na área dos pais da aplicação.',
    ],
    'certificate' => [
        'subject' => 'desafio concluído, o certificado está pronto',
        'first' => 'O desafio está concluído e a criança conquistou o Certificado de Responsabilidade. Parabéns a ambos!',
        'second' => 'Abra a aplicação PetPrep, escreva os nomes e guarde ou imprima o certificado. Encontra lá também o relatório com a pontuação de cuidados.',
    ],
    'report' => [
        'subject' => 'desafio terminado, o relatório está pronto',
        'first' => 'O desafio terminou. Desta vez ainda não chegou para o certificado, mas o relatório mostra claramente o que correu bem e o que não correu.',
        'second' => 'Abra o relatório na aplicação PetPrep e vejam-no juntos. É uma boa base para falar sobre um animal a sério.',
    ],
    'game_over' => [
        'subject' => 'o animal foi para o abrigo virtual',
        'first' => 'O animal foi para o abrigo virtual porque esteve demasiado tempo sem os cuidados essenciais. O desafio terminou.',
        'second' => 'Nenhum animal real sofreu, e o PetPrep serve precisamente para o descobrir agora. O relatório está à sua espera na aplicação; conversem com calma sobre o que aconteceu.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Lembretes por e-mail',
        'text' => 'Enviamos-lhe e-mails curtos sobre o animal da criança: quando a semana grátis termina, quando ninguém cuida do animal e quando o desafio está concluído.',
        'turn_off' => 'Desativar os lembretes',
        'off_title' => 'Os lembretes estão desativados',
        'off_text' => 'Não lhe enviaremos mais estes e-mails. Continuará a receber os códigos para entrar na sua conta.',
        'turn_on' => 'Ativar novamente',
    ],
];
