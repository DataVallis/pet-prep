<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Prøveugen slutter',
    'days_label' => 'Dage, hvor dit barn passede dyret',
    'opt_out' => 'Send mig ikke flere påmindelser',
    'trial_ending' => [
        'subject' => 'den gratis uge slutter snart',
        'first' => 'Dit barns gratis uge med dyret er næsten forbi. Det er et godt tidspunkt at se på sammen, hvordan det gik.',
        'second' => 'Når ugen slutter, falder dyret i søvn, og der kan ikke ske det noget ondt. Rapporten om den første uge venter i PetPrep-appen.',
    ],
    'trial_ended' => [
        'subject' => 'den gratis uge er slut',
        'first' => 'Den gratis uge er slut. Dyret sover, er i sikkerhed og har ikke brug for pasning, mens det sover.',
        'second' => 'Rapporten om ugen venter i PetPrep-appen. Gå den igennem med dit barn: Hvad var let, hvad var svært, og hvem huskede dyret om morgenen? Det er også der, du beslutter, om I fortsætter.',
    ],
    'child_inactive' => [
        'subject' => 'ingen har passet dyret i 24 timer',
        'first' => 'Intet barn har passet dyret i 24 timer.',
        'second' => 'Fortsætter det sådan, kommer dyret snart på det virtuelle internat, og udfordringen slutter. Mind dit barn om at åbne appen. Er I ude at rejse, eller er dit barn sygt, kan du slå pause til i forældredelen af appen.',
    ],
    'certificate' => [
        'subject' => 'udfordringen er gennemført, certifikatet er klar',
        'first' => 'Udfordringen er gennemført, og dit barn har fortjent Ansvarscertifikatet. Tillykke til jer begge!',
        'second' => 'Åbn PetPrep-appen, skriv navnene, og gem eller udskriv certifikatet. Der finder du også rapporten med plejescoren.',
    ],
    'report' => [
        'subject' => 'udfordringen er slut, rapporten er klar',
        'first' => 'Udfordringen er slut. Det var ikke helt nok til certifikatet denne gang, men rapporten viser tydeligt, hvad der gik godt, og hvad der ikke gjorde.',
        'second' => 'Åbn rapporten i PetPrep-appen, og gå den igennem med dit barn. Den er et godt grundlag for en snak om et rigtigt kæledyr.',
    ],
    'game_over' => [
        'subject' => 'dyret er kommet på det virtuelle internat',
        'first' => 'Dyret er kommet på det virtuelle internat, fordi det var for længe uden den nødvendige pasning. Udfordringen er slut.',
        'second' => 'Der er ikke sket noget med et rigtigt dyr, og PetPrep er netop til for at finde ud af det nu. Rapporten venter i appen; tal roligt med dit barn om, hvad der skete.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Påmindelser på e-mail',
        'text' => 'Vi sender dig korte e-mails om dit barns dyr: når den gratis uge slutter, når ingen passer dyret, og når udfordringen er gennemført.',
        'turn_off' => 'Slå påmindelser fra',
        'off_title' => 'Påmindelser er slået fra',
        'off_text' => 'Vi sender dig ikke flere af disse e-mails. Du får stadig koder til at logge ind på din konto.',
        'turn_on' => 'Slå til igen',
    ],
];
