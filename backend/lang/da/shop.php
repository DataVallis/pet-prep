<?php

// M6-S09: e-mails and the voucher PDF of the website shop (WEBSITE_SALES_SPEC §3.6).
// One file per website language; keep the keys identical in all 15 (ShopEmailLangTest).

return [
    'gift_subject' => 'Dit gavekort fra PetPrep',
    'gift_preheader' => 'Koden til en 12 uger lang PetPrep-udfordring, klar til at give væk.',
    'gift_intro' => 'Tak for din bestilling. Her er dit gavekort til en 12 uger lang PetPrep-udfordring.',
    'code_label' => 'Gavekortskode',
    'valid_until' => 'Gyldigt til :date',
    'how_title' => 'Sådan giver du det',
    'step_print' => 'Udskriv gavekortet, der er vedhæftet denne e-mail, og skriv, hvem det er til, og hvem det er fra.',
    'step_redeem' => 'Forælderen logger ind på :url med den samme konto som i PetPrep-appen og indtaster koden.',
    'step_start' => 'I appen vælger forælderen det kæledyr, udfordringen gælder, og de 12 uger begynder.',
    'redeem_button' => 'Indløs gavekortet',
    'kit_title' => 'Inkluderet: Kæledyrsløftet',
    'kit_text' => 'Et familiesæt til udskrivning, der hjælper med samtalen om at få et kæledyr. Download det her:',
    'kit_subject' => 'Dit Kæledyrsløfte-sæt',
    'kit_preheader' => 'Dit familiesæt til udskrivning er klar til download.',
    'kit_intro' => 'Tak for din bestilling. Dit Kæledyrsløfte-sæt til udskrivning er klar til download.',
    'download' => 'Download sættet (PDF)',
    'download_lang' => 'PDF på :language',
    'links_valid' => 'Downloadlinkene virker i :days dage. Hvis de er udløbet, så svar blot på denne e-mail.',
    'help' => 'Har du mistet koden eller et spørgsmål? Svar på denne e-mail eller skriv til :email og angiv bestilling :number.',
    // The same without the lost-code question (orders without a code: the promise kit).
    'help_kit' => 'Har du et spørgsmål? Svar på denne e-mail eller skriv til :email og angiv bestilling :number.',
    'hello' => 'Hej,',
    'signoff' => 'Venlig hilsen',
    'signature' => 'Curio og PetPrep-teamet',
    'receipt' => 'Kvittering og faktura får du separat fra Link, som håndterer betalingen for PetPrep.',
    'order' => 'Bestilling :number',
    'pdf_title' => 'Gavekort',
    'pdf_product' => '12 uger lang PetPrep-udfordring',
    'pdf_tagline' => 'Giv ikke en hvalp. Giv en prøveperiode.',
    // Line for the child on the printed voucher (website voucher.child) — informal on purpose.
    'pdf_child' => 'Dit kæledyr venter allerede på dig.',
    'pdf_for' => 'Til',
    'pdf_from' => 'Fra',
    'pdf_code' => 'Kode',
    'pdf_valid' => 'Gyldigt til',
    'pdf_redeem' => 'Indløs på',
    'pdf_file' => 'petprep-gavekort',
    // Sender name of the shop e-mails in this language (David 2026-11-17: translated).
    'from_name' => 'Curio fra PetPrep',
    'language_name' => 'dansk',
];
