<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Kraj probnog tjedna',
    'days_label' => 'Dani kada se dijete brinulo za ljubimca',
    'opt_out' => 'Ne šaljite mi više podsjetnike',
    'trial_ending' => [
        'subject' => 'besplatni tjedan uskoro završava',
        'first' => 'Besplatni tjedan vašeg djeteta s ljubimcem uskoro završava. Dobar je trenutak da zajedno pogledate kako je prošlo.',
        'second' => 'Kad tjedan završi, ljubimac zaspi i ne može mu se dogoditi ništa loše. Izvještaj o prvom tjednu čeka vas u aplikaciji PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'besplatni tjedan je završio',
        'first' => 'Besplatni tjedan je završio. Ljubimac spava, na sigurnom je i dok spava ne treba brigu.',
        'second' => 'Izvještaj o tjednu čeka vas u aplikaciji PetPrep. Pregledajte ga zajedno s djetetom: što je bilo lako, što teško i tko se ujutro sjetio ljubimca. Ondje odlučujete i hoćete li nastaviti.',
    ],
    'child_inactive' => [
        'subject' => 'već 24 sata nitko se nije pobrinuo za ljubimca',
        'first' => 'Već 24 sata nijedno se dijete nije pobrinulo za ljubimca.',
        'second' => 'Ako se to nastavi, ljubimac će uskoro otići u virtualno sklonište i izazov će završiti. Podsjetite dijete da otvori aplikaciju. Ako ste na putu ili je dijete bolesno, uključite pauzu u roditeljskom dijelu aplikacije.',
    ],
    'certificate' => [
        'subject' => 'izazov je završen, certifikat je spreman',
        'first' => 'Izazov je završen i vaše je dijete zaslužilo Certifikat odgovornosti. Čestitamo i vama i djetetu!',
        'second' => 'Otvorite aplikaciju PetPrep, upišite imena te spremite ili ispišite certifikat. Ondje je i izvještaj s ocjenom brige.',
    ],
    'report' => [
        'subject' => 'izazov je završen, izvještaj je spreman',
        'first' => 'Izazov je završen. Za certifikat ovaj put još nije bilo dovoljno, ali izvještaj jasno pokazuje što je bilo dobro, a što nije.',
        'second' => 'Otvorite izvještaj u aplikaciji PetPrep i pregledajte ga zajedno s djetetom. Dobra je osnova za razgovor o pravom ljubimcu.',
    ],
    'game_over' => [
        'subject' => 'ljubimac je otišao u virtualno sklonište',
        'first' => 'Ljubimac je otišao u virtualno sklonište jer je predugo bio bez nužne brige. Izazov je završio.',
        'second' => 'Nijednoj pravoj životinji nije se ništa dogodilo, a PetPrep služi upravo tome da to saznate sada. Izvještaj vas čeka u aplikaciji, a s djetetom mirno razgovarajte o tome što se dogodilo.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Podsjetnici e-poštom',
        'text' => 'Šaljemo vam kratke poruke o ljubimcu vašeg djeteta: kad besplatni tjedan završava, kad se nitko ne brine za ljubimca i kad je izazov završen.',
        'turn_off' => 'Isključi podsjetnike',
        'off_title' => 'Podsjetnici su isključeni',
        'off_text' => 'Više vam nećemo slati ove poruke. Kodove za prijavu u račun i dalje ćete dobivati.',
        'turn_on' => 'Ponovno uključi',
    ],
];
