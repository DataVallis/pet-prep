<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Einde van de proefweek',
    'days_label' => 'Dagen waarop je kind voor het dier zorgde',
    'opt_out' => 'Stuur me geen herinneringen meer',
    'trial_ending' => [
        'subject' => 'de gratis week loopt bijna af',
        'first' => 'De gratis week van je kind met het dier is bijna voorbij. Een goed moment om samen te kijken hoe het ging.',
        'second' => 'Als de week voorbij is, valt het dier in slaap en kan er niets ergs gebeuren. Het verslag van de eerste week staat klaar in de PetPrep-app.',
    ],
    'trial_ended' => [
        'subject' => 'de gratis week is voorbij',
        'first' => 'De gratis week is voorbij. Het dier slaapt, is veilig en heeft zolang geen zorg nodig.',
        'second' => 'Het verslag van de week staat klaar in de PetPrep-app. Bekijk het samen met je kind: wat was makkelijk, wat was moeilijk en wie dacht er \'s ochtends aan het dier? Daar beslis je ook of jullie doorgaan.',
    ],
    'child_inactive' => [
        'subject' => 'al 24 uur heeft niemand voor het dier gezorgd',
        'first' => 'Al 24 uur heeft geen enkel kind voor het dier gezorgd.',
        'second' => 'Als dit zo doorgaat, gaat het dier binnenkort naar het virtuele asiel en eindigt de uitdaging. Herinner je kind eraan de app te openen. Zijn jullie op reis of is je kind ziek, zet dan de pauze aan in het oudergedeelte van de app.',
    ],
    'certificate' => [
        'subject' => 'de uitdaging is voltooid, het certificaat staat klaar',
        'first' => 'De uitdaging is voltooid en je kind heeft het Verantwoordelijkheidscertificaat verdiend. Gefeliciteerd allebei!',
        'second' => 'Open de PetPrep-app, vul de namen in en bewaar of print het certificaat. Daar vind je ook het verslag met de zorgscore.',
    ],
    'report' => [
        'subject' => 'de uitdaging is afgelopen, het verslag staat klaar',
        'first' => 'De uitdaging is afgelopen. Voor het certificaat was het deze keer nog niet genoeg, maar het verslag laat duidelijk zien wat goed ging en wat niet.',
        'second' => 'Open het verslag in de PetPrep-app en bekijk het samen met je kind. Het is een goede basis voor een gesprek over een echt huisdier.',
    ],
    'game_over' => [
        'subject' => 'het dier is naar het virtuele asiel',
        'first' => 'Het dier is naar het virtuele asiel gegaan omdat het te lang zonder de nodige zorg was. De uitdaging is afgelopen.',
        'second' => 'Er is geen echt dier iets overkomen, en PetPrep is er juist om dit nu te ontdekken. Het verslag staat klaar in de app; praat rustig met je kind over wat er is gebeurd.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Herinneringen per e-mail',
        'text' => 'We sturen je korte e-mails over het dier van je kind: als de gratis week afloopt, als niemand voor het dier zorgt en als de uitdaging klaar is.',
        'turn_off' => 'Herinneringen uitzetten',
        'off_title' => 'De herinneringen staan uit',
        'off_text' => 'We sturen je deze e-mails niet meer. Codes om in te loggen op je account krijg je nog wel.',
        'turn_on' => 'Weer aanzetten',
    ],
];
