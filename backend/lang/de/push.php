<?php

/*
 * Push texts — German (Austria, 2026-12-13; same keys as lang/en). The child is
 * addressed with »du«, parents with »Sie«. Bodies never contain any name; the
 * child's name never appears in any push (lock screens are public). `title` is the
 * fallback — the push title is the pet's name when the parent set one.
 */

return [
    'title' => 'PetPrep',

    'soft' => [
        'hunger' => 'Dein Hund schaut dich lieb an und zeigt auf den Futternapf.',
        'thirst' => 'Dein Hund schaut dich lieb an und zeigt auf den leeren Wassernapf.',
        'hygiene' => 'Dein Hund schaut dich lieb an und zeigt auf ein Malheur, das weggeputzt werden muss.',
    ],

    'critical' => [
        'hunger' => 'Dein Hund hat großen Hunger. Füttere ihn, so schnell du kannst.',
        'thirst' => 'Dein Hund hat großen Durst. Gib ihm Wasser, so schnell du kannst.',
        'hygiene' => 'Dein Hund hat ein Malheur gemacht! Mach es so schnell wie möglich sauber, sonst wird er krank.',
    ],

    'wait' => [
        'hunger' => 'Dein Hund bekommt Hunger. Die nächste Mahlzeit ist um :time — vergiss sie nicht.',
        'thirst' => 'Dein Hund hat Durst. Um :time kannst du ihm wieder Wasser geben — vergiss es nicht.',
    ],

    'clean_first' => [
        'hunger' => 'Dein Hund hat Hunger, aber zuerst muss das Malheur weggeputzt werden. Dann kannst du ihn füttern.',
        'thirst' => 'Dein Hund hat Durst, aber zuerst muss das Malheur weggeputzt werden. Dann kannst du ihm Wasser geben.',
    ],

    'tidy_first' => [
        'hunger' => 'Dein Hund hat Hunger, aber räum zuerst weg, was er zerkaut hat, und gib ihm ein Spielzeug. Dann kannst du ihn füttern.',
        'thirst' => 'Dein Hund hat Durst, aber räum zuerst weg, was er zerkaut hat, und gib ihm ein Spielzeug. Dann kannst du ihm Wasser geben.',
    ],

    'clean_and_tidy_first' => [
        'hunger' => 'Dein Hund hat Hunger, aber putz zuerst das Malheur weg, räum weg, was er zerkaut hat, und gib ihm ein Spielzeug. Dann kannst du ihn füttern.',
        'thirst' => 'Dein Hund hat Durst, aber putz zuerst das Malheur weg, räum weg, was er zerkaut hat, und gib ihm ein Spielzeug. Dann kannst du ihm Wasser geben.',
    ],

    'clean_first_wait' => [
        'hunger' => 'Dein Hund hat Hunger, aber zuerst muss das Malheur weggeputzt werden. Die nächste Mahlzeit ist um :time.',
        'thirst' => 'Dein Hund hat Durst, aber zuerst muss das Malheur weggeputzt werden. Um :time kannst du ihm wieder Wasser geben.',
    ],

    'tidy_first_wait' => [
        'hunger' => 'Dein Hund hat Hunger, aber räum zuerst weg, was er zerkaut hat, und gib ihm ein Spielzeug. Die nächste Mahlzeit ist um :time.',
        'thirst' => 'Dein Hund hat Durst, aber räum zuerst weg, was er zerkaut hat, und gib ihm ein Spielzeug. Um :time kannst du ihm wieder Wasser geben.',
    ],

    'clean_and_tidy_first_wait' => [
        'hunger' => 'Dein Hund hat Hunger, aber putz zuerst das Malheur weg, räum weg, was er zerkaut hat, und gib ihm ein Spielzeug. Die nächste Mahlzeit ist um :time.',
        'thirst' => 'Dein Hund hat Durst, aber putz zuerst das Malheur weg, räum weg, was er zerkaut hat, und gib ihm ein Spielzeug. Um :time kannst du ihm wieder Wasser geben.',
    ],

    'tidy' => [
        'soft' => 'Dein Hund hat etwas zerkaut. Räum es weg und gib ihm ein Spielzeug.',
        'critical' => 'Dein Hund hat einen Hausschuh zerkaut! Räum ihn weg und gib ihm so schnell wie möglich ein Spielzeug, sonst wird er krank.',
    ],

    'clean_and_tidy' => [
        'soft' => 'Dein Hund wartet: Putz das Malheur weg, räum weg, was er zerkaut hat, und gib ihm ein Spielzeug.',
        'critical' => 'Putz das Malheur weg, räum weg, was er zerkaut hat, und gib deinem Hund so schnell wie möglich ein Spielzeug, sonst wird er krank.',
    ],

    'walk_reminder' => 'Dein Hund sehnt sich nach einem richtigen Spaziergang. Gehen wir?',
    'medicine_due' => 'Zeit für die Medizin vom Tierarzt. Öffne die App und gib sie jetzt.',

    'take_out_reminder' => 'Guten Morgen! Nach der Nacht muss dein Hund bald raus. Drück auf „Rausgehen“.',

    'take_out_reminder_evening' => 'Dein Hund muss vor dem Schlafengehen noch einmal raus. Drück auf „Rausgehen“.',
    'take_out_reminder_evening_at' => 'Dein Hund muss vor dem Schlafengehen noch einmal raus — spätestens um :time. Drück auf „Rausgehen“.',

    'parent_alarm' => 'Ihr Kind hat sich heute nicht um den Hund gekümmert.',

    'parent_alarm_detail' => [
        'hunger' => 'Der Hund hat seit über einer Stunde kein Futter bekommen.',
        'thirst' => 'Der Hund hat seit über einer Stunde kein Wasser bekommen.',
        'hygiene' => 'Ein Malheur ist seit über einer Stunde nicht weggeputzt worden.',
    ],

    'illness' => [
        'child' => [
            'hygiene' => 'Dein Hund hat zu lange im Schmutz gelebt und ist krank geworden. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            'walk' => 'Dein Hund war gestern nicht spazieren und ist krank geworden. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            'other' => 'Dein Hund ist krank geworden. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
        ],
        'parent' => [
            'hygiene' => 'Der Hund ist krank geworden, weil ein Malheur nicht weggeputzt wurde. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            'walk' => 'Der Hund ist krank geworden, weil er gestern nicht spazieren war. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            'other' => 'Der Hund ist krank geworden. Er bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
        ],
    ],

    'game_over' => [
        'child' => 'Dein Hund ist ins Tierheim gekommen, weil sich zu lange niemand um ihn gekümmert hat. Sprich mit deinen Eltern.',
        'parent' => 'Der Hund ist ins Tierheim gekommen, weil er 24 Stunden ohne die nötigste Pflege war. Wählen Sie in der App, wie es weitergeht.',
    ],

    'trial_ending' => 'Die Gratiswoche mit dem Hund endet morgen. Sehen Sie, wie es gelaufen ist, und setzen Sie die 12-Wochen-Challenge in der App fort.',

    'trial_follow_up' => 'Der Hund schläft friedlich und wartet. Sie können die 12-Wochen-Challenge jederzeit in der App fortsetzen.',

    'payment_required' => [
        'child' => 'Das Spiel wartet auf deine Eltern. Dein Hund ist sicher und ruht sich aus.',
        'parent' => 'Der Gratis-Test ist vorbei. Der Hund wartet sicher, bis Sie die 12-Wochen-Challenge in der App freischalten.',
        'parent_no_trial' => 'Der Hund wartet sicher, bis Sie die 12-Wochen-Challenge in der App freischalten.',
        'parent_trial_ended' => 'Die Gratiswoche ist vorbei. Der Bericht wartet in der App, und der Hund schläft friedlich, bis Sie die Challenge fortsetzen.',
        'child_trial_ended' => 'Dein Hund schläft und wartet auf dich.',
    ],

    'cat' => [
        'soft' => [
            'hunger' => 'Deine Katze schaut dich lieb an und sitzt beim leeren Futternapf.',
            'thirst' => 'Deine Katze schaut dich lieb an und sitzt beim leeren Wassernapf.',
            'hygiene' => 'Deine Katze schaut dich lieb an — neben dem Katzenklo ist ein Malheur, das weggeputzt werden muss.',
        ],

        'critical' => [
            'hunger' => 'Deine Katze hat großen Hunger. Füttere sie, so schnell du kannst.',
            'thirst' => 'Deine Katze hat großen Durst. Gib ihr Wasser, so schnell du kannst.',
            'hygiene' => 'Deine Katze hat neben das Katzenklo gemacht! Mach es so schnell wie möglich sauber, sonst wird sie krank.',
        ],

        'wait' => [
            'hunger' => 'Deine Katze bekommt Hunger. Die nächste Mahlzeit ist um :time — vergiss sie nicht.',
            'thirst' => 'Deine Katze hat Durst. Um :time kannst du ihr wieder Wasser geben — vergiss es nicht.',
        ],

        'clean_first' => [
            'hunger' => 'Deine Katze hat Hunger, aber zuerst muss das Malheur weggeputzt werden. Dann kannst du sie füttern.',
            'thirst' => 'Deine Katze hat Durst, aber zuerst muss das Malheur weggeputzt werden. Dann kannst du ihr Wasser geben.',
        ],

        'scratcher_first' => [
            'hunger' => 'Deine Katze hat Hunger, aber trag sie zuerst zum Kratzbaum und lob sie. Dann kannst du sie füttern.',
            'thirst' => 'Deine Katze hat Durst, aber trag sie zuerst zum Kratzbaum und lob sie. Dann kannst du ihr Wasser geben.',
        ],

        'clean_and_scratcher_first' => [
            'hunger' => 'Deine Katze hat Hunger, aber putz zuerst das Malheur weg, trag sie dann zum Kratzbaum und lob sie. Dann kannst du sie füttern.',
            'thirst' => 'Deine Katze hat Durst, aber putz zuerst das Malheur weg, trag sie dann zum Kratzbaum und lob sie. Dann kannst du ihr Wasser geben.',
        ],

        'clean_first_wait' => [
            'hunger' => 'Deine Katze hat Hunger, aber zuerst muss das Malheur weggeputzt werden. Die nächste Mahlzeit ist um :time.',
            'thirst' => 'Deine Katze hat Durst, aber zuerst muss das Malheur weggeputzt werden. Um :time kannst du ihr wieder Wasser geben.',
        ],

        'scratcher_first_wait' => [
            'hunger' => 'Deine Katze hat Hunger, aber trag sie zuerst zum Kratzbaum und lob sie. Die nächste Mahlzeit ist um :time.',
            'thirst' => 'Deine Katze hat Durst, aber trag sie zuerst zum Kratzbaum und lob sie. Um :time kannst du ihr wieder Wasser geben.',
        ],

        'clean_and_scratcher_first_wait' => [
            'hunger' => 'Deine Katze hat Hunger, aber putz zuerst das Malheur weg, trag sie dann zum Kratzbaum und lob sie. Die nächste Mahlzeit ist um :time.',
            'thirst' => 'Deine Katze hat Durst, aber putz zuerst das Malheur weg, trag sie dann zum Kratzbaum und lob sie. Um :time kannst du ihr wieder Wasser geben.',
        ],

        'scratcher' => [
            'soft' => 'Deine Katze hat am Sofa gekratzt. Trag sie zum Kratzbaum und lob sie.',
            'critical' => 'Deine Katze hat am Sofa gekratzt! Trag sie so schnell wie möglich zum Kratzbaum und lob sie, sonst wird sie krank.',
        ],

        'clean_and_scratcher' => [
            'soft' => 'Deine Katze wartet: Putz das Malheur weg, trag sie dann zum Kratzbaum und lob sie.',
            'critical' => 'Putz das Malheur weg, trag deine Katze zum Kratzbaum und lob sie so schnell wie möglich, sonst wird sie krank.',
        ],

        'play_reminder' => 'Deine Katze hat heute noch nicht gespielt und wartet auf die Federangel. Spielen wir?',

        'litter_reminder' => 'Deine Katze war auf dem Katzenklo. Schaufle es bald aus, bevor es zu riechen beginnt.',

        'parent_alarm' => 'Ihr Kind hat sich heute nicht um die Katze gekümmert.',

        'parent_alarm_detail' => [
            'hunger' => 'Die Katze hat seit über einer Stunde kein Futter bekommen.',
            'thirst' => 'Die Katze hat seit über einer Stunde kein Wasser bekommen.',
            'hygiene' => 'Um ein Malheur hat sich seit über einer Stunde niemand gekümmert.',
        ],

        'illness' => [
            'child' => [
                'hygiene' => 'Deine Katze hat zu lange im Schmutz gelebt und ist krank geworden. Sie bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
                'other' => 'Deine Katze ist krank geworden. Sie bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            ],
            'parent' => [
                'hygiene' => 'Die Katze ist krank geworden, weil sich niemand um ein Malheur gekümmert hat. Sie bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
                'other' => 'Die Katze ist krank geworden. Sie bleibt 12 Stunden zur Beobachtung beim Tierarzt.',
            ],
        ],

        'game_over' => [
            'child' => 'Deine Katze ist ins Tierheim gekommen, weil sich zu lange niemand um sie gekümmert hat. Sprich mit deinen Eltern.',
            'parent' => 'Die Katze ist ins Tierheim gekommen, weil sie 24 Stunden ohne die nötigste Pflege war. Wählen Sie in der App, wie es weitergeht.',
        ],

        'pet_birthday' => [
            'child' => 'Alles Gute zum Geburtstag! Deine Katze wird heute 1 Jahr alt. Komm feiern!',
            'parent' => 'Die Katze wird heute 1 Jahr alt. Sehen Sie sich die Feier in der App an.',
        ],

        'payment_required' => [
            'child' => 'Das Spiel wartet auf deine Eltern. Deine Katze ist sicher und ruht sich aus.',
            'parent' => 'Der Gratis-Test ist vorbei. Die Katze wartet sicher, bis Sie die 12-Wochen-Challenge in der App freischalten.',
            'parent_no_trial' => 'Die Katze wartet sicher, bis Sie die 12-Wochen-Challenge in der App freischalten.',
            'parent_trial_ended' => 'Die Gratiswoche ist vorbei. Der Bericht wartet in der App, und die Katze schläft friedlich, bis Sie die Challenge fortsetzen.',
            'child_trial_ended' => 'Deine Katze schläft und wartet auf dich.',
        ],

        'trial_ending' => 'Die Gratiswoche mit der Katze endet morgen. Sehen Sie, wie es gelaufen ist, und setzen Sie die 12-Wochen-Challenge in der App fort.',
        'trial_follow_up' => 'Die Katze schläft friedlich und wartet. Sie können die 12-Wochen-Challenge jederzeit in der App fortsetzen.',

        'upgrade_reminder' => 'Ihr Kind kümmert sich seit 7 Tagen um die Katze. Zeit für den echten Test? In der App können Sie die 12-Wochen-Challenge mit derselben Katze starten.',
    ],

    'upgrade_reminder' => 'Ihr Kind kümmert sich seit 7 Tagen um den Hund. Zeit für den echten Test? In der App können Sie die 12-Wochen-Challenge mit demselben Hund starten.',

    'chapter_wish' => 'Ihr Kind wünscht sich das nächste Kapitel, „Teenager“. Mehr dazu lesen Sie in der App.',
    'chapter_wish_3' => 'Ihr Kind wünscht sich das nächste Kapitel, „Alter“. Mehr dazu lesen Sie in der App.',

    'command_learned' => [
        'body' => 'Der Hund hat ein neues Kommando gelernt: „:command“!',
        'other' => 'Der Hund hat ein neues Kommando gelernt!',
        'commands' => [
            'sit' => 'Sitz',
            'come' => 'Komm',
            'place' => 'Platz',
            'potty' => 'Pipi draußen',
            'heel' => 'Fuß',
            'leave' => 'Lass es',
            'wait' => 'Warte',
        ],
    ],

    'care_reminder' => [
        'groomer_visit' => 'Zeit für einen Besuch beim Hundefriseur. Bestätigen Sie ihn in der App, sobald er erledigt ist.',
        'bath' => 'Zeit für ein Bad. Bestätigen Sie es in der App, sobald es erledigt ist.',
    ],

    'pet_birthday' => [
        'child' => 'Alles Gute zum Geburtstag! Dein Hund wird heute 1 Jahr alt. Komm feiern!',
        'parent' => 'Der Hund wird heute 1 Jahr alt. Sehen Sie sich die Feier in der App an.',
    ],

    'pet_ready' => [
        'child' => 'Alles ist bereit. Komm und sag Hallo!',
        'parent' => 'Alles ist bereit. Das Haustier wartet in der App.',
    ],

    'challenge_completed' => [
        'certificate' => 'Die 12-Wochen-PetPrep-Challenge Ihres Kindes ist abgeschlossen! Öffnen Sie die App, um das Verantwortungszertifikat zu erstellen.',
        'report' => 'Die 12-Wochen-PetPrep-Challenge Ihres Kindes ist zu Ende. Der Bericht zur Challenge wartet in der App auf Sie.',
    ],

    'wish_created' => [
        'body' => 'Ihr Kind wünscht sich :item.',
    ],
    'wish_items' => [
        'dog_bed' => 'ein Bett',
        'cat_basket' => 'einen Korb',
        'dog_bowls' => 'Näpfe',
        'cat_bowls' => 'Näpfe',
        'dog_rope' => 'ein Zerrseil',
        'dog_squeaky' => 'ein Quietschspielzeug',
        'cat_mouse' => 'eine Plüschmaus',
        'cat_feather' => 'eine Federangel',
        'dog_treats' => 'Leckerlis',
        'cat_treats' => 'Leckerlis',
        'other' => 'etwas Neues',
    ],
    'item_ready' => [
        'dog_bed' => 'Das neue Bett ist da. Komm schauen!',
        'cat_basket' => 'Der neue Korb ist da. Komm schauen!',
        'dog_bowls' => 'Die neuen Näpfe sind da. Komm schauen!',
        'cat_bowls' => 'Die neuen Näpfe sind da. Komm schauen!',
        'dog_rope' => 'Das neue Zerrseil ist da. Komm schauen!',
        'dog_squeaky' => 'Das neue Quietschspielzeug ist da. Komm schauen!',
        'cat_mouse' => 'Die neue Plüschmaus ist da. Komm schauen!',
        'cat_feather' => 'Die neue Federangel ist da. Komm schauen!',
        'dog_treats' => 'Die Leckerlis sind da. Komm schauen!',
        'cat_treats' => 'Die Leckerlis sind da. Komm schauen!',
        'other' => 'Etwas Neues ist da. Komm schauen!',
    ],

    // M6-P04 »Moj pravi ljubljenček« (PHASE2_SPEC §6 P9): the parents' reminders for the family's
    // REAL pet. Parents only; title = the real pet's name; the body never names a child.
    'real_pet' => [
        'health_one' => 'Heute fällig: :what.',
        'health_many' => 'Heute sind :count Gesundheitserinnerungen fällig. Markieren Sie sie in der App, wenn sie erledigt sind.',
        'streak' => ':days Tage in Folge: Einige Aufgaben von heute sind noch offen. Haken Sie sie in der App ab, wenn sie erledigt sind.',
        'kinds' => [
            'vaccination' => 'Impfung',
            'parasites' => 'Parasitenschutz',
            'vet_check' => 'Tierarztbesuch',
            'medication' => 'Medikament',
            'grooming' => 'Fellpflege',
            'other' => 'eine Gesundheitserinnerung',
        ],
    ],
];
