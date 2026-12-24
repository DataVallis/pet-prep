<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Konec preizkusa',
    'days_label' => 'Dnevi, ko je otrok skrbel za ljubljenčka',
    'opt_out' => 'Ne pošiljajte mi več opomnikov',
    'trial_ending' => [
        'subject' => 'brezplačni teden se izteka',
        'first' => 'Brezplačni teden vašega otroka z ljubljenčkom se bo kmalu končal. To je dober trenutek, da skupaj pogledate, kako je šlo.',
        'second' => 'Ko se teden konča, ljubljenček zaspi in se mu ne more zgoditi nič hudega. Poročilo o prvem tednu vas čaka v aplikaciji PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'brezplačni teden je končan',
        'first' => 'Brezplačni teden je končan. Ljubljenček spi in je na varnem, med spanjem pa ne potrebuje skrbi.',
        'second' => 'Poročilo o tednu vas čaka v aplikaciji PetPrep. Preglejte ga skupaj z otrokom: kaj je bilo lahko, kaj težko in kdo se je zjutraj spomnil na ljubljenčka. Tam se tudi odločite, ali boste nadaljevali.',
    ],
    'child_inactive' => [
        'subject' => 'že 24 ur ni nihče poskrbel za ljubljenčka',
        'first' => 'Za ljubljenčka že 24 ur ni poskrbel noben otrok.',
        'second' => 'Če se to nadaljuje, bo ljubljenček kmalu odšel v virtualno zavetišče in izziv se bo končal. Spomnite otroka, naj odpre aplikacijo. Če ste na poti ali je otrok bolan, v starševskem delu aplikacije vklopite premor.',
    ],
    'certificate' => [
        'subject' => 'izziv je zaključen, certifikat je pripravljen',
        'first' => 'Izziv je zaključen in vaš otrok si je prislužil Certifikat odgovornosti. Čestitke obema!',
        'second' => 'Odprite aplikacijo PetPrep, vpišite imeni in certifikat shranite ali natisnite. Tam je tudi poročilo z oceno skrbi.',
    ],
    'report' => [
        'subject' => 'izziv je zaključen, poročilo je pripravljeno',
        'first' => 'Izziv je zaključen. Za certifikat tokrat še ni bilo dovolj, poročilo pa jasno pokaže, kaj je šlo dobro in kaj ne.',
        'second' => 'Odprite poročilo v aplikaciji PetPrep in ga preglejte skupaj z otrokom. To je dobra osnova za pogovor o pravem ljubljenčku.',
    ],
    'game_over' => [
        'subject' => 'ljubljenček je odšel v virtualno zavetišče',
        'first' => 'Ljubljenček je odšel v virtualno zavetišče, ker predolgo ni dobil nujne skrbi. Izziv je končan.',
        'second' => 'Nobeni pravi živali se ni nič zgodilo in PetPrep je namenjen prav temu, da to ugotovite zdaj. Poročilo vas čaka v aplikaciji, z otrokom pa se mirno pogovorite o tem, kaj se je zgodilo.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Opomniki po e-pošti',
        'text' => 'Pošiljamo vam kratka sporočila o ljubljenčku vašega otroka: ko se brezplačni teden izteče, ko nihče ne skrbi za ljubljenčka in ko je izziv zaključen.',
        'turn_off' => 'Izklopi opomnike',
        'off_title' => 'Opomniki so izklopljeni',
        'off_text' => 'Teh sporočil vam ne bomo več pošiljali. Kode za prijavo v račun boste še vedno prejeli.',
        'turn_on' => 'Znova vklopi',
    ],
];
