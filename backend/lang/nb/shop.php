<?php

// M6-S09: e-mails and the voucher PDF of the website shop (WEBSITE_SALES_SPEC §3.6).
// One file per website language; keep the keys identical in all 15 (ShopEmailLangTest).

return [
    'gift_subject' => 'Gavekortet ditt fra PetPrep',
    'gift_preheader' => 'Koden til en 12 uker lang PetPrep-utfordring, klar til å gis bort.',
    'gift_intro' => 'Takk for bestillingen. Her er gavekortet ditt til én 12 uker lang PetPrep-utfordring.',
    'code_label' => 'Gavekortkode',
    'valid_until' => 'Gyldig til :date',
    'how_title' => 'Slik gir du det bort',
    'step_print' => 'Skriv ut gavekortet som er vedlagt denne e-posten, og fyll inn hvem det er til og fra.',
    'step_redeem' => 'Forelderen logger inn på :url med samme konto som i PetPrep-appen og skriver inn koden.',
    'step_start' => 'I appen velger forelderen kjæledyret utfordringen gjelder, og de 12 ukene begynner.',
    'redeem_button' => 'Løs inn gavekortet',
    'kit_title' => 'Inkludert: Kjæledyrløftet',
    'kit_text' => 'Et familiesett for utskrift som hjelper samtalen om å skaffe kjæledyr. Last det ned her:',
    'kit_subject' => 'Kjæledyrløftet ditt',
    'kit_preheader' => 'Familiesettet ditt for utskrift er klart til nedlasting.',
    'kit_intro' => 'Takk for bestillingen. Kjæledyrløftet ditt for utskrift er klart til nedlasting.',
    'download' => 'Last ned settet (PDF)',
    'download_lang' => 'PDF på :language',
    'links_valid' => 'Nedlastingslenkene virker i :days dager. Hvis de har utløpt, svarer du bare på denne e-posten.',
    'help' => 'Mistet koden eller har du et spørsmål? Svar på denne e-posten eller skriv til :email og oppgi bestilling :number.',
    // The same without the lost-code question (orders without a code: the promise kit).
    'help_kit' => 'Har du et spørsmål? Svar på denne e-posten eller skriv til :email og oppgi bestilling :number.',
    'hello' => 'Hei,',
    'signoff' => 'Vennlig hilsen',
    'signature' => 'Curio og PetPrep-teamet',
    'receipt' => 'Kvittering og faktura får du separat fra Link, som behandler betalingen for PetPrep.',
    'order' => 'Bestilling :number',
    'pdf_title' => 'Gavekort',
    'pdf_product' => '12 uker lang PetPrep-utfordring',
    'pdf_tagline' => 'Ikke gi bort en valp. Gi bort en prøveperiode.',
    // Line for the child on the printed voucher (website voucher.child) — informal on purpose.
    'pdf_child' => 'Kjæledyret ditt venter allerede på deg.',
    'pdf_for' => 'Til',
    'pdf_from' => 'Fra',
    'pdf_code' => 'Kode',
    'pdf_valid' => 'Gyldig til',
    'pdf_redeem' => 'Løs inn på',
    'pdf_file' => 'petprep-gavekort',
    // Sender name of the shop e-mails in this language (David 2026-11-17: translated).
    'from_name' => 'Curio fra PetPrep',
    'language_name' => 'norsk',
];
