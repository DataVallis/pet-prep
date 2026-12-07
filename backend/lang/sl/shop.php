<?php

// M6-S09: e-mails and the voucher PDF of the website shop (WEBSITE_SALES_SPEC §3.6).
// One file per website language; keep the keys identical in all 15 (ShopEmailLangTest).

return [
    'gift_subject' => 'Vaš darilni bon PetPrep',
    'gift_preheader' => 'Koda za 12-tedenski izziv PetPrep, pripravljena za podaritev.',
    'gift_intro' => 'Hvala za naročilo. Tukaj je vaš darilni bon za en 12-tedenski izziv PetPrep.',
    'code_label' => 'Koda bona',
    'valid_until' => 'Velja do :date',
    'how_title' => 'Kako ga podarite',
    'step_print' => 'Natisnite bon, ki je priložen tej e-pošti, in izpolnite, komu ga podarjate in od koga je.',
    'step_redeem' => 'Starš se na :url prijavi z istim računom kot v aplikaciji PetPrep in vnese kodo.',
    'step_start' => 'V aplikaciji starš izbere ljubljenčka, za katerega je izziv, in 12 tednov se začne.',
    'redeem_button' => 'Unovči bon',
    'kit_title' => 'Priloženo: komplet Obljuba o ljubljenčku',
    'kit_text' => 'Družinski komplet za tisk za pogovor o tem, ali bi vzeli žival. Prenesete ga tukaj:',
    'kit_subject' => 'Vaš komplet Obljuba o ljubljenčku',
    'kit_preheader' => 'Vaš družinski komplet za tisk je pripravljen za prenos.',
    'kit_intro' => 'Hvala za naročilo. Vaš družinski komplet za tisk Obljuba o ljubljenčku je pripravljen za prenos.',
    'download' => 'Prenesi komplet (PDF)',
    'download_lang' => 'PDF v jeziku: :language',
    'links_valid' => 'Povezave za prenos delujejo :days dni. Če potečejo, preprosto odgovorite na to e-pošto.',
    'help' => 'Ste izgubili kodo ali imate vprašanje? Odgovorite na to e-pošto ali pišite na :email in navedite naročilo :number.',
    // The same without the lost-code question (orders without a code: the promise kit).
    'help_kit' => 'Imate vprašanje? Odgovorite na to e-pošto ali pišite na :email in navedite naročilo :number.',
    'hello' => 'Pozdravljeni,',
    'signoff' => 'Lep pozdrav,',
    'signature' => 'Curio in ekipa PetPrep',
    'receipt' => 'Potrdilo o plačilu in račun prejmete ločeno od podjetja Link, ki za PetPrep obdela plačilo.',
    'order' => 'Naročilo :number',
    'pdf_title' => 'Darilni bon',
    'pdf_product' => '12-tedenski izziv PetPrep',
    'pdf_tagline' => 'Ne podarite kužka. Podarite preizkus.',
    // Line for the child on the printed voucher (website voucher.child) — informal on purpose.
    'pdf_child' => 'Tvoj ljubljenček te že čaka.',
    'pdf_for' => 'Za',
    'pdf_from' => 'Od',
    'pdf_code' => 'Koda',
    'pdf_valid' => 'Velja do',
    'pdf_redeem' => 'Unovčite na',
    'pdf_file' => 'petprep-darilni-bon',
    // Sender name of the shop e-mails in this language (David 2026-11-17: translated).
    'from_name' => 'Curio iz PetPrep',
    'language_name' => 'slovenščina',
];
