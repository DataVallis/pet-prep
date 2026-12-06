<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hei :name,',
    'verify_subject' => 'Vahvista sähköpostiosoitteesi',
    'verify_preheader' => 'PetPrep-vahvistuskoodisi',
    'verify_intro' => 'Syötä tämä koodi PetPrep-sovellukseen vahvistaaksesi sähköpostiosoitteesi:',
    'reset_subject' => 'Vaihda PetPrep-salasanasi',
    'reset_preheader' => 'Koodisi uutta salasanaa varten',
    'reset_intro' => 'Saimme pyynnön PetPrep-tilisi salasanan vaihtamisesta. Syötä tämä koodi sovellukseen ja valitse uusi salasana:',
    'code_label' => 'Koodisi',
    'valid_minutes' => 'Koodi on voimassa :minutes minuuttia.',
    'valid_hours' => 'Koodi on voimassa :hours tuntia.',
    'verify_ignore' => 'Jos et luonut PetPrep-tiliä, voit jättää tämän viestin huomiotta.',
    'reset_ignore' => 'Jos et pyytänyt uutta salasanaa, jätä tämä viesti huomiotta. Salasanasi pysyy ennallaan.',
    'never_share' => 'PetPrep ei koskaan kysy sinulta tätä koodia. Älä kerro sitä kenellekään.',
    'signoff' => 'PetPrep-tiimi',
    'footer' => 'Saat tämän viestin, koska osoite kuuluu PetPrep-vanhempaintiliin.',
];
