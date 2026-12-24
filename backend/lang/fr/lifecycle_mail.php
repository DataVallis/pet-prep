<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Fin de la semaine d\'essai',
    'days_label' => 'Jours où votre enfant s\'est occupé de l\'animal',
    'opt_out' => 'Ne plus m\'envoyer de rappels',
    'trial_ending' => [
        'subject' => 'la semaine gratuite se termine bientôt',
        'first' => 'La semaine gratuite de votre enfant avec l\'animal touche à sa fin. C\'est le bon moment pour regarder ensemble comment cela s\'est passé.',
        'second' => 'À la fin de la semaine, l\'animal s\'endort et rien de mal ne peut lui arriver. Le rapport de la première semaine vous attend dans l\'application PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'la semaine gratuite est terminée',
        'first' => 'La semaine gratuite est terminée. L\'animal dort, il est en sécurité et n\'a pas besoin de soins pendant ce temps.',
        'second' => 'Le rapport de la semaine vous attend dans l\'application PetPrep. Parcourez-le avec votre enfant : ce qui était facile, ce qui était difficile et qui a pensé à l\'animal le matin. C\'est aussi là que vous décidez de continuer ou non.',
    ],
    'child_inactive' => [
        'subject' => 'personne ne s\'est occupé de l\'animal depuis 24 heures',
        'first' => 'Aucun enfant ne s\'est occupé de l\'animal depuis 24 heures.',
        'second' => 'Si cela continue, l\'animal partira bientôt au refuge virtuel et le défi s\'arrêtera. Rappelez à votre enfant d\'ouvrir l\'application. Si vous êtes en voyage ou si votre enfant est malade, activez la pause dans l\'espace parents de l\'application.',
    ],
    'certificate' => [
        'subject' => 'défi terminé, le certificat est prêt',
        'first' => 'Le défi est terminé et votre enfant a obtenu le Certificat de responsabilité. Félicitations à vous deux !',
        'second' => 'Ouvrez l\'application PetPrep, saisissez les noms, puis enregistrez ou imprimez le certificat. Vous y trouverez aussi le rapport avec le score de soins.',
    ],
    'report' => [
        'subject' => 'défi terminé, le rapport est prêt',
        'first' => 'Le défi est terminé. Cette fois, cela n\'a pas suffi pour le certificat, mais le rapport montre clairement ce qui a bien fonctionné et ce qui n\'a pas marché.',
        'second' => 'Ouvrez le rapport dans l\'application PetPrep et parcourez-le avec votre enfant. C\'est une bonne base pour parler d\'un véritable animal.',
    ],
    'game_over' => [
        'subject' => 'l\'animal est parti au refuge virtuel',
        'first' => 'L\'animal est parti au refuge virtuel, car il est resté trop longtemps sans soins essentiels. Le défi est terminé.',
        'second' => 'Aucun véritable animal n\'a souffert, et PetPrep sert justement à le découvrir maintenant. Le rapport vous attend dans l\'application ; parlez calmement avec votre enfant de ce qui s\'est passé.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Rappels par e-mail',
        'text' => 'Nous vous envoyons de courts e-mails au sujet de l\'animal de votre enfant : à la fin de la semaine gratuite, quand personne ne s\'occupe de l\'animal et quand le défi est terminé.',
        'turn_off' => 'Désactiver les rappels',
        'off_title' => 'Les rappels sont désactivés',
        'off_text' => 'Nous ne vous enverrons plus ces e-mails. Vous recevrez toujours les codes de connexion à votre compte.',
        'turn_on' => 'Les réactiver',
    ],
];
