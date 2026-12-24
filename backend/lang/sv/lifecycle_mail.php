<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Provveckan slutar',
    'days_label' => 'Dagar då ditt barn tog hand om djuret',
    'opt_out' => 'Skicka inga fler påminnelser',
    'trial_ending' => [
        'subject' => 'gratisveckan är snart slut',
        'first' => 'Ditt barns gratisvecka med djuret är nästan slut. Det är ett bra tillfälle att titta tillsammans på hur det gick.',
        'second' => 'När veckan är slut somnar djuret och inget ont kan hända det. Rapporten om den första veckan väntar i PetPrep-appen.',
    ],
    'trial_ended' => [
        'subject' => 'gratisveckan är slut',
        'first' => 'Gratisveckan är slut. Djuret sover, är tryggt och behöver ingen skötsel medan det sover.',
        'second' => 'Rapporten om veckan väntar i PetPrep-appen. Gå igenom den med ditt barn: vad var lätt, vad var svårt och vem kom ihåg djuret på morgonen? Där bestämmer du också om ni ska fortsätta.',
    ],
    'child_inactive' => [
        'subject' => 'ingen har tagit hand om djuret på 24 timmar',
        'first' => 'Inget barn har tagit hand om djuret på 24 timmar.',
        'second' => 'Om det fortsätter så hamnar djuret snart på det virtuella djurhemmet och utmaningen tar slut. Påminn ditt barn om att öppna appen. Om ni är på resa eller barnet är sjukt kan du slå på paus i appens föräldradel.',
    ],
    'certificate' => [
        'subject' => 'utmaningen är klar, certifikatet är redo',
        'first' => 'Utmaningen är klar och ditt barn har förtjänat Ansvarscertifikatet. Grattis till er båda!',
        'second' => 'Öppna PetPrep-appen, skriv in namnen och spara eller skriv ut certifikatet. Där finns också rapporten med omsorgspoängen.',
    ],
    'report' => [
        'subject' => 'utmaningen är slut, rapporten är redo',
        'first' => 'Utmaningen är slut. Det räckte inte riktigt till certifikatet den här gången, men rapporten visar tydligt vad som gick bra och vad som inte gjorde det.',
        'second' => 'Öppna rapporten i PetPrep-appen och gå igenom den med ditt barn. Den är en bra grund för ett samtal om ett riktigt husdjur.',
    ],
    'game_over' => [
        'subject' => 'djuret har hamnat på det virtuella djurhemmet',
        'first' => 'Djuret har hamnat på det virtuella djurhemmet eftersom det var för länge utan nödvändig skötsel. Utmaningen är slut.',
        'second' => 'Inget riktigt djur har farit illa, och PetPrep finns just för att ta reda på det nu. Rapporten väntar i appen; prata lugnt med ditt barn om vad som hände.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Påminnelser via e-post',
        'text' => 'Vi skickar korta mejl om ditt barns djur: när gratisveckan tar slut, när ingen tar hand om djuret och när utmaningen är klar.',
        'turn_off' => 'Stäng av påminnelser',
        'off_title' => 'Påminnelserna är avstängda',
        'off_text' => 'Vi skickar inte fler sådana mejl. Du får fortfarande koder för att logga in på ditt konto.',
        'turn_on' => 'Slå på igen',
    ],
];
