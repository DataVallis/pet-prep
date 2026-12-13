<?php

/*
 * Account deletion + data export (M2-08) — German (Austria, 2026-12-13). Same keys as lang/en.
 */

return [
    'deletion' => [
        // The word the parent types to unlock a deletion (the app shows the word of its language).
        'confirm_word' => 'LÖSCHEN',
        'confirm_word_invalid' => 'Geben Sie :word ein, um das Löschen zu bestätigen.',
        'confirm_required' => 'Bitte bestätigen Sie das Löschen.',
        'password_required' => 'Geben Sie Ihr Passwort ein.',
    ],

    'export' => [
        'about' => 'Export der Familiendaten aus der PetPrep-App (DSGVO Art. 15 und 20). '
            .'Zeiten sind in UTC (ISO 8601), Datumsangaben (local_date) in der Zeitzone des Haustiers (pets[].timezone). '
            .'Links zu Bildern und Videos der Hunde sind nur begrenzt gültig (media[].expires_at, growth[] bis growth_expires_at).',
        'about_pets' => 'Export der Familiendaten aus der PetPrep-App (DSGVO Art. 15 und 20). '
            .'Zeiten sind in UTC (ISO 8601), Datumsangaben (local_date) in der Zeitzone des Haustiers (pets[].timezone). '
            .'Links zu Bildern und Videos der Haustiere sind nur begrenzt gültig (media[].expires_at, growth[] bis growth_expires_at).',
        // Download file name: <prefix>-<family-local date>.json (ASCII only).
        'filename_prefix' => 'petprep-export',
    ],
];
