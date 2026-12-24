<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Prøveuken slutter',
    'days_label' => 'Dager barnet ditt tok vare på dyret',
    'opt_out' => 'Ikke send meg flere påminnelser',
    'trial_ending' => [
        'subject' => 'gratisuken er snart over',
        'first' => 'Barnets gratisuke med dyret er nesten over. Det er et fint tidspunkt å se sammen på hvordan det gikk.',
        'second' => 'Når uken er over, sovner dyret, og ingenting galt kan skje med det. Rapporten om den første uken venter i PetPrep-appen.',
    ],
    'trial_ended' => [
        'subject' => 'gratisuken er over',
        'first' => 'Gratisuken er over. Dyret sover, er trygt og trenger ikke stell mens det sover.',
        'second' => 'Rapporten om uken venter i PetPrep-appen. Gå gjennom den med barnet: Hva var lett, hva var vanskelig, og hvem husket dyret om morgenen? Der bestemmer du også om dere skal fortsette.',
    ],
    'child_inactive' => [
        'subject' => 'ingen har tatt vare på dyret på 24 timer',
        'first' => 'Ingen barn har tatt vare på dyret på 24 timer.',
        'second' => 'Fortsetter det slik, havner dyret snart på det virtuelle dyrehjemmet, og utfordringen tar slutt. Minn barnet på å åpne appen. Er dere på reise eller er barnet sykt, kan du slå på pause i foreldredelen av appen.',
    ],
    'certificate' => [
        'subject' => 'utfordringen er fullført, sertifikatet er klart',
        'first' => 'Utfordringen er fullført, og barnet ditt har fortjent Ansvarssertifikatet. Gratulerer til dere begge!',
        'second' => 'Åpne PetPrep-appen, skriv inn navnene og lagre eller skriv ut sertifikatet. Der finner du også rapporten med omsorgspoengene.',
    ],
    'report' => [
        'subject' => 'utfordringen er over, rapporten er klar',
        'first' => 'Utfordringen er over. Det holdt ikke helt til sertifikatet denne gangen, men rapporten viser tydelig hva som gikk bra og hva som ikke gjorde det.',
        'second' => 'Åpne rapporten i PetPrep-appen og gå gjennom den med barnet. Den er et godt utgangspunkt for en samtale om et ekte kjæledyr.',
    ],
    'game_over' => [
        'subject' => 'dyret har havnet på det virtuelle dyrehjemmet',
        'first' => 'Dyret har havnet på det virtuelle dyrehjemmet fordi det var for lenge uten nødvendig stell. Utfordringen er over.',
        'second' => 'Ingen ekte dyr har blitt skadet, og PetPrep er til nettopp for å finne ut av dette nå. Rapporten venter i appen; snakk rolig med barnet om det som skjedde.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Påminnelser på e-post',
        'text' => 'Vi sender deg korte e-poster om barnets dyr: når gratisuken slutter, når ingen tar vare på dyret og når utfordringen er fullført.',
        'turn_off' => 'Slå av påminnelser',
        'off_title' => 'Påminnelsene er slått av',
        'off_text' => 'Vi sender deg ikke flere av disse e-postene. Du får fortsatt koder for å logge inn på kontoen din.',
        'turn_on' => 'Slå på igjen',
    ],
];
