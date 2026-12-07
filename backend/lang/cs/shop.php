<?php

// M6-S09: e-mails and the voucher PDF of the website shop (WEBSITE_SALES_SPEC §3.6).
// One file per website language; keep the keys identical in all 15 (ShopEmailLangTest).

return [
    'gift_subject' => 'Váš dárkový poukaz PetPrep',
    'gift_preheader' => 'Kód na 12týdenní výzvu PetPrep, připravený k darování.',
    'gift_intro' => 'Děkujeme za objednávku. Zde je váš dárkový poukaz na jednu 12týdenní výzvu PetPrep.',
    'code_label' => 'Kód poukazu',
    'valid_until' => 'Platí do :date',
    'how_title' => 'Jak ho darovat',
    'step_print' => 'Vytiskněte poukaz přiložený k tomuto e-mailu a vyplňte, pro koho je a od koho.',
    'step_redeem' => 'Rodič se na :url přihlásí stejným účtem jako v aplikaci PetPrep a zadá kód.',
    'step_start' => 'V aplikaci rodič vybere mazlíčka, pro kterého je výzva, a začne 12 týdnů.',
    'redeem_button' => 'Uplatnit poukaz',
    'kit_title' => 'Součástí je sada Slib pro mazlíčka',
    'kit_text' => 'Rodinná sada k vytištění pro rozhovor o pořízení zvířete. Stáhnete ji zde:',
    'kit_subject' => 'Vaše sada Slib pro mazlíčka',
    'kit_preheader' => 'Vaše rodinná sada k vytištění je připravena ke stažení.',
    'kit_intro' => 'Děkujeme za objednávku. Vaše sada Slib pro mazlíčka k vytištění je připravena ke stažení.',
    'download' => 'Stáhnout sadu (PDF)',
    'download_lang' => 'PDF v jazyce: :language',
    'links_valid' => 'Odkazy ke stažení fungují :days dní. Pokud vyprší, stačí odpovědět na tento e-mail.',
    'help' => 'Ztratili jste kód nebo máte otázku? Odpovězte na tento e-mail nebo napište na :email a uveďte objednávku :number.',
    // The same without the lost-code question (orders without a code: the promise kit).
    'help_kit' => 'Máte otázku? Odpovězte na tento e-mail nebo napište na :email a uveďte objednávku :number.',
    'hello' => 'Dobrý den,',
    'signoff' => 'S pozdravem',
    'signature' => 'Curio a tým PetPrep',
    'receipt' => 'Potvrzení o platbě a fakturu obdržíte zvlášť od společnosti Link, která pro PetPrep zpracovává platbu.',
    'order' => 'Objednávka :number',
    'pdf_title' => 'Dárkový poukaz',
    'pdf_product' => '12týdenní výzva PetPrep',
    'pdf_tagline' => 'Nedarujte štěně. Darujte zkoušku.',
    // Line for the child on the printed voucher (website voucher.child) — informal on purpose.
    'pdf_child' => 'Tvůj mazlíček už na tebe čeká.',
    'pdf_for' => 'Pro',
    'pdf_from' => 'Od',
    'pdf_code' => 'Kód',
    'pdf_valid' => 'Platí do',
    'pdf_redeem' => 'Uplatněte na',
    'pdf_file' => 'petprep-darkovy-poukaz',
    // Sender name of the shop e-mails in this language (David 2026-11-17: translated).
    'from_name' => 'Curio z PetPrep',
    'language_name' => 'čeština',
];
