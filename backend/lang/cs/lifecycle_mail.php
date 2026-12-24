<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Konec zkušebního týdne',
    'days_label' => 'Dny, kdy se dítě o mazlíčka staralo',
    'opt_out' => 'Už mi neposílejte připomínky',
    'trial_ending' => [
        'subject' => 'bezplatný týden brzy skončí',
        'first' => 'Bezplatný týden vašeho dítěte s mazlíčkem se blíží ke konci. Je dobrá chvíle se společně podívat, jak to šlo.',
        'second' => 'Až týden skončí, mazlíček usne a nic zlého se mu nemůže stát. Zpráva o prvním týdnu na vás čeká v aplikaci PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'bezplatný týden skončil',
        'first' => 'Bezplatný týden skončil. Mazlíček spí, je v bezpečí a během spánku nepotřebuje péči.',
        'second' => 'Zpráva o týdnu na vás čeká v aplikaci PetPrep. Projděte si ji s dítětem: co bylo snadné, co těžké a kdo si ráno na mazlíčka vzpomněl. Tam se také rozhodnete, zda budete pokračovat.',
    ],
    'child_inactive' => [
        'subject' => 'o mazlíčka se už 24 hodin nikdo nepostaral',
        'first' => 'O mazlíčka se už 24 hodin žádné dítě nepostaralo.',
        'second' => 'Pokud to tak půjde dál, mazlíček brzy odejde do virtuálního útulku a výzva skončí. Připomeňte dítěti, ať otevře aplikaci. Pokud jste na cestách nebo je dítě nemocné, zapněte v rodičovské části aplikace pauzu.',
    ],
    'certificate' => [
        'subject' => 'výzva je dokončena, certifikát je připraven',
        'first' => 'Výzva je dokončena a vaše dítě si zasloužilo Certifikát odpovědnosti. Gratulujeme vám oběma!',
        'second' => 'Otevřete aplikaci PetPrep, vyplňte jména a certifikát uložte nebo vytiskněte. Najdete tam i zprávu s hodnocením péče.',
    ],
    'report' => [
        'subject' => 'výzva skončila, zpráva je připravena',
        'first' => 'Výzva skončila. Na certifikát to tentokrát ještě nestačilo, zpráva ale jasně ukazuje, co se dařilo a co ne.',
        'second' => 'Otevřete zprávu v aplikaci PetPrep a projděte si ji s dítětem. Je to dobrý základ pro rozhovor o skutečném mazlíčkovi.',
    ],
    'game_over' => [
        'subject' => 'mazlíček odešel do virtuálního útulku',
        'first' => 'Mazlíček odešel do virtuálního útulku, protože byl příliš dlouho bez nezbytné péče. Výzva skončila.',
        'second' => 'Žádnému skutečnému zvířeti se nic nestalo a PetPrep je tu právě proto, abyste to zjistili teď. Zpráva na vás čeká v aplikaci; promluvte si s dítětem v klidu o tom, co se stalo.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Připomínky e-mailem',
        'text' => 'Posíláme vám krátké e-maily o mazlíčkovi vašeho dítěte: když končí bezplatný týden, když se o mazlíčka nikdo nestará a když je výzva dokončena.',
        'turn_off' => 'Vypnout připomínky',
        'off_title' => 'Připomínky jsou vypnuté',
        'off_text' => 'Tyto e-maily vám už nebudeme posílat. Kódy pro přihlášení k účtu budete dostávat dál.',
        'turn_on' => 'Znovu zapnout',
    ],
];
