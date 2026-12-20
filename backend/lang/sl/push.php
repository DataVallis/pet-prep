<?php

/*
 * Push texts — Slovenian (M3-02, PRODUCT_SPEC §6/§7, DECISIONS 2026-10-05;
 * moved here from PushCopy in M1-18, byte-identical). Bodies never contain
 * any name; the child's name never appears in any push (Expo / APNs / FCM are
 * third parties, lock screens are public). `title` is the fallback — the push
 * title is the pet's name when the parent set one (PushCopy::title(), David
 * 2026-10-17).
 * Rendered per device in `device_push_tokens.locale` (App\Services\Push\PushCopy).
 */

return [
    'title' => 'PetPrep',

    'soft' => [
        'hunger' => 'Tvoj kuža te milo gleda in kaže na posodo s hrano.',
        'thirst' => 'Tvoj kuža te milo gleda in kaže na prazno posodo za vodo.',
        'hygiene' => 'Tvoj kuža te milo gleda in kaže na nered, ki ga je treba počistiti.',
    ],

    'critical' => [
        'hunger' => 'Tvoj kuža je zelo lačen. Nahrani ga čim prej.',
        'thirst' => 'Tvoj kuža je zelo žejen. Daj mu vodo čim prej.',
        'hygiene' => 'Kuža je naredil nered! Počisti ga čim prej, sicer bo zbolel.',
    ],

    // M3-12 (David 7. 10. 2026): opomnik nikoli ne zahteva dejanja, ki ga aplikacija
    // trenutno zavrne — namesto »nahrani zdaj« pove, kdaj bo mogoče, ali »najprej počisti«.
    'wait' => [
        'hunger' => 'Tvoj kuža postaja lačen. Naslednji obrok je ob :time — ne pozabi nanj.',
        'thirst' => 'Tvoj kuža je žejen. Vodo mu lahko spet daš ob :time — ne pozabi nanj.',
    ],

    'clean_first' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej je treba počistiti nered. Potem ga lahko nahraniš.',
        'thirst' => 'Tvoj kuža je žejen, a najprej je treba počistiti nered. Potem mu lahko daš vodo.',
    ],

    // M5-R06-06b (David 9. 10. 2026): hrana in voda sta zavrnjeni, dokler je odprt pregrizen
    // predmet, a čiščenje ga ne razreši — pospravi se z igračo (»najprej pospravi«).
    'tidy_first' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej pospravi, kar je pregriznil, in mu daj igračo. Potem ga lahko nahraniš.',
        'thirst' => 'Tvoj kuža je žejen, a najprej pospravi, kar je pregriznil, in mu daj igračo. Potem mu lahko daš vodo.',
    ],

    'clean_and_tidy_first' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej počisti nered, pospravi, kar je pregriznil, in mu daj igračo. Potem ga lahko nahraniš.',
        'thirst' => 'Tvoj kuža je žejen, a najprej počisti nered, pospravi, kar je pregriznil, in mu daj igračo. Potem mu lahko daš vodo.',
    ],

    // M5-R06-06b (David 9. 10. 2026, M3-12): isti prvi korak, a hrana / voda je tudi po čiščenju
    // mogoča šele kasneje danes — čas namesto »potem ga lahko nahraniš«.
    'clean_first_wait' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej je treba počistiti nered. Naslednji obrok je ob :time.',
        'thirst' => 'Tvoj kuža je žejen, a najprej je treba počistiti nered. Vodo mu lahko spet daš ob :time.',
    ],

    'tidy_first_wait' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej pospravi, kar je pregriznil, in mu daj igračo. Naslednji obrok je ob :time.',
        'thirst' => 'Tvoj kuža je žejen, a najprej pospravi, kar je pregriznil, in mu daj igračo. Vodo mu lahko spet daš ob :time.',
    ],

    'clean_and_tidy_first_wait' => [
        'hunger' => 'Tvoj kuža je lačen, a najprej počisti nered, pospravi, kar je pregriznil, in mu daj igračo. Naslednji obrok je ob :time.',
        'thirst' => 'Tvoj kuža je žejen, a najprej počisti nered, pospravi, kar je pregriznil, in mu daj igračo. Vodo mu lahko spet daš ob :time.',
    ],

    // M3-12: odprt pregrizen predmet se ne počisti z drgnjenjem, ampak pospravi z igračo.
    'tidy' => [
        'soft' => 'Tvoj kuža je nekaj pregriznil. Pospravi in mu daj igračo.',
        'critical' => 'Kuža je pregriznil copat! Pospravi in mu daj igračo čim prej, sicer bo zbolel.',
    ],

    'clean_and_tidy' => [
        'soft' => 'Tvoj kuža te čaka: počisti nered, pospravi pregrizeno in mu daj igračo.',
        'critical' => 'Počisti nered, pospravi pregrizeno in kužku daj igračo čim prej, sicer bo zbolel.',
    ],

    // David 17. 10. 2026: o korakih, ne »ven« — »Pelji ven« (lulanje mladička) sprehoda ne šteje.
    // M5-T12 (QA, zasebnost): eno nevtralno besedilo za vse otroke — brez enote (koraki / potiski
    // vozička), ker gre obvestilo prek Expo / APNs / FCM in se vidi na zaklenjenem zaslonu.
    'walk_reminder' => 'Tvoj kuža si želi na pravi sprehod. Gremo?',
    'medicine_due' => 'Čas je za zdravilo od veterinarja. Odpri aplikacijo in ga daj zdaj.',

    // M5-R02 (David 8. 11. 2026, »ja, daj 30 min«): noč (tihe ure) se je končala, mladiček mora
    // kmalu ven. Samo otrokom, brez imen; brez števila minut (rok se šteje izven tihih ur).
    'take_out_reminder' => 'Dobro jutro! Kuža mora po noči čim prej ven. Pritisni »Pelji ven«.',

    // David 26. 11. 2026: začetek večernega okna (2 h pred nočnimi tihimi urami) — mladiček mora
    // pred spanjem še ven. Samo otrokom, brez imen, enkrat na dan.
    'take_out_reminder_evening' => 'Kuža mora pred spanjem še ven. Pritisni »Pelji ven«.',
    // David 2026-11-27: the same, sent inside the window, with the bedtime (pet clock, 12 / 24 h per phone).
    'take_out_reminder_evening_at' => 'Kuža mora pred spanjem še ven — najkasneje ob :time. Pritisni »Pelji ven«.',

    // David 9. 10. 2026: staršem vikamo (brand/README, glas) — pri obeh vrstah.
    'parent_alarm' => 'Vaš otrok danes ni poskrbel za psa.',

    'parent_alarm_detail' => [
        'hunger' => 'Kuža je že več kot uro brez hrane.',
        'thirst' => 'Kuža je že več kot uro brez vode.',
        'hygiene' => 'Nered že več kot uro ni počiščen.',
    ],

    'illness' => [
        'child' => [
            'hygiene' => 'Kuža je predolgo živel v neredu in je zbolel. 12 ur bo na opazovanju pri veterinarju.',
            'walk' => 'Kuža včeraj ni bil na sprehodu in je zbolel. 12 ur bo na opazovanju pri veterinarju.',
            'other' => 'Kuža je zbolel. 12 ur bo na opazovanju pri veterinarju.',
        ],
        'parent' => [
            'hygiene' => 'Kuža je zbolel, ker nered ni bil počiščen. 12 ur bo na opazovanju pri veterinarju.',
            'walk' => 'Kuža je zbolel, ker včeraj ni bil na sprehodu. 12 ur bo na opazovanju pri veterinarju.',
            'other' => 'Kuža je zbolel. 12 ur bo na opazovanju pri veterinarju.',
        ],
    ],

    'game_over' => [
        'child' => 'Kuža je odšel v zavetišče, ker zanj predolgo ni nihče poskrbel. Pogovori se s starši.',
        'parent' => 'Kuža je odšel v zavetišče, ker 24 ur ni dobil nujne skrbi. V aplikaciji izberite, kako naprej.',
    ],

    // M3-11 (PAYMENTS_SPEC): 6. dan preizkusa (samo starši) in zaklep do plačila.
    // M6-T01 (TRIAL_SPEC T9): dan pred koncem 7-dnevnega preizkusa (samo starši).
    'trial_ending' => 'Jutri se konča brezplačni teden s kužkom. Poglejte, kako je šlo, in v aplikaciji nadaljujte 12-tedenski izziv.',

    // M6-T01: 7 in 30 dni po koncu preizkusa (samo starši, nato nič več).
    'trial_follow_up' => 'Kuža mirno spi in čaka. 12-tedenski izziv lahko nadaljujete v aplikaciji kadarkoli.',

    'payment_required' => [
        'child' => 'Igra počaka na starša. Tvoj kuža je na varnem in počiva.',
        'parent' => 'Brezplačni preizkus je končan. Kuža varno čaka, dokler v aplikaciji ne odklenete 12-tedenskega izziva.',
        'parent_no_trial' => 'Kuža varno čaka, dokler v aplikaciji ne odklenete 12-tedenskega izziva.',
        // M6-T01: konec 7-dnevnega preizkusa (otrok brez cen in pozivov k nakupu).
        'parent_trial_ended' => 'Brezplačni teden je za vami. Poročilo vas čaka v aplikaciji, kuža pa mirno spi, dokler ne nadaljujete izziva.',
        'child_trial_ended' => 'Kuža spi in te čaka.',
    ],

    /*
     * M5-R06-06 (načrt T8, CAT_SPEC §6 / §9): mačja besedila. »Muca« je ženskega spola
     * (»muca je lačna«, »bo zbolela«, »jo / ji«) — zato ločeni ključi, ne zamenjava besede.
     * PushCopy za mačko izbere `cat.<ključ>`, na pasji ključ pade le pri ključih samo za psa
     * (sprehod, grizenje). Osnutek Claude, čaka Davidov pregled pred vklopom mačk (R06-09) —
     * docs/product/CAT_TEXTS_REVIEW.md. En samostalnik za vse faze, kot pri psu.
     */
    'cat' => [
        'soft' => [
            'hunger' => 'Tvoja muca te milo gleda in sedi ob prazni posodi za hrano.',
            'thirst' => 'Tvoja muca te milo gleda in sedi ob prazni posodi za vodo.',
            'hygiene' => 'Tvoja muca te milo gleda — zraven peska je nered, ki ga je treba počistiti.',
        ],

        'critical' => [
            'hunger' => 'Tvoja muca je zelo lačna. Nahrani jo čim prej.',
            'thirst' => 'Tvoja muca je zelo žejna. Daj ji vodo čim prej.',
            'hygiene' => 'Muca je naredila nered zraven peska! Počisti ga čim prej, sicer bo zbolela.',
        ],

        // M3-12: naslednji obrok / voda je mogoča kasneje danes.
        'wait' => [
            'hunger' => 'Tvoja muca postaja lačna. Naslednji obrok je ob :time — ne pozabi nanj.',
            'thirst' => 'Tvoja muca je žejna. Vodo ji lahko spet daš ob :time — ne pozabi nanjo.',
        ],

        // M3-12: hrana in voda sta zavrnjeni, dokler je zraven peska odprt nered.
        'clean_first' => [
            'hunger' => 'Tvoja muca je lačna, a najprej je treba počistiti nered. Potem jo lahko nahraniš.',
            'thirst' => 'Tvoja muca je žejna, a najprej je treba počistiti nered. Potem ji lahko daš vodo.',
        ],

        // M3-12 (QA m3, R06-05): odprto je samo praskanje — čiščenje ga ne razreši, praskalnik ga.
        'scratcher_first' => [
            'hunger' => 'Tvoja muca je lačna, a najprej jo odnesi na praskalnik in jo pohvali. Potem jo lahko nahraniš.',
            'thirst' => 'Tvoja muca je žejna, a najprej jo odnesi na praskalnik in jo pohvali. Potem ji lahko daš vodo.',
        ],

        // M3-12: praskanje in nered zraven peska.
        'clean_and_scratcher_first' => [
            'hunger' => 'Tvoja muca je lačna, a najprej počisti nered, nato jo odnesi na praskalnik in jo pohvali. Potem jo lahko nahraniš.',
            'thirst' => 'Tvoja muca je žejna, a najprej počisti nered, nato jo odnesi na praskalnik in jo pohvali. Potem ji lahko daš vodo.',
        ],

        // M3-12 (QA R06-06 m1): isti prvi koraki, a hrana / voda je tudi po čiščenju mogoča šele
        // kasneje danes — brez »potem jo lahko nahraniš«, namesto tega čas.
        'clean_first_wait' => [
            'hunger' => 'Tvoja muca je lačna, a najprej je treba počistiti nered. Naslednji obrok je ob :time.',
            'thirst' => 'Tvoja muca je žejna, a najprej je treba počistiti nered. Vodo ji lahko spet daš ob :time.',
        ],

        'scratcher_first_wait' => [
            'hunger' => 'Tvoja muca je lačna, a najprej jo odnesi na praskalnik in jo pohvali. Naslednji obrok je ob :time.',
            'thirst' => 'Tvoja muca je žejna, a najprej jo odnesi na praskalnik in jo pohvali. Vodo ji lahko spet daš ob :time.',
        ],

        'clean_and_scratcher_first_wait' => [
            'hunger' => 'Tvoja muca je lačna, a najprej počisti nered, nato jo odnesi na praskalnik in jo pohvali. Naslednji obrok je ob :time.',
            'thirst' => 'Tvoja muca je žejna, a najprej počisti nered, nato jo odnesi na praskalnik in jo pohvali. Vodo ji lahko spet daš ob :time.',
        ],

        // M5-R06-05: muca je opraskala kavč — razreši se z odnosom na praskalnik in pohvalo, ne s čiščenjem.
        'scratcher' => [
            'soft' => 'Tvoja muca je opraskala kavč. Odnesi jo na praskalnik in jo pohvali.',
            'critical' => 'Muca je opraskala kavč! Čim prej jo odnesi na praskalnik in jo pohvali, sicer bo zbolela.',
        ],

        'clean_and_scratcher' => [
            'soft' => 'Tvoja muca te čaka: počisti nered, nato jo odnesi na praskalnik in jo pohvali.',
            'critical' => 'Čim prej počisti nered, muco odnesi na praskalnik in jo pohvali, sicer bo zbolela.',
        ],

        // M5-R06-04: dnevni opomnik za igro (namesto sprehoda).
        'play_reminder' => 'Tvoja muca se danes še ni igrala in čaka na palico s peresom. Se greva igrat?',

        // M5-R06-05: pesek je treba počistiti v naslednji uri.
        'litter_reminder' => 'Tvoja muca je bila na pesku. Počisti ga čim prej, preden začne smrdeti.',

        'parent_alarm' => 'Vaš otrok danes ni poskrbel za muco.',

        'parent_alarm_detail' => [
            'hunger' => 'Muca je že več kot uro brez hrane.',
            'thirst' => 'Muca je že več kot uro brez vode.',
            'hygiene' => 'Za nered že več kot uro ni nihče poskrbel.',
        ],

        // Muca zaradi zamujenega sprehoda nikoli ne zboli (CAT_SPEC Q2) — razloga `walk` ni.
        'illness' => [
            'child' => [
                'hygiene' => 'Muca je predolgo živela v neredu in je zbolela. 12 ur bo na opazovanju pri veterinarju.',
                'other' => 'Muca je zbolela. 12 ur bo na opazovanju pri veterinarju.',
            ],
            'parent' => [
                'hygiene' => 'Muca je zbolela, ker za nered ni nihče poskrbel. 12 ur bo na opazovanju pri veterinarju.',
                'other' => 'Muca je zbolela. 12 ur bo na opazovanju pri veterinarju.',
            ],
        ],

        'game_over' => [
            'child' => 'Muca je odšla v zavetišče, ker zanjo predolgo ni nihče poskrbel. Pogovori se s starši.',
            'parent' => 'Muca je odšla v zavetišče, ker 24 ur ni dobila nujne skrbi. V aplikaciji izberite, kako naprej.',
        ],

        // M5-T13: prvi rojstni dan (naslov je ime, besedilo brez imena).
        'pet_birthday' => [
            'child' => 'Vse najboljše! Tvoja muca je danes stara 1 leto. Pridi praznovat!',
            'parent' => 'Muca danes praznuje prvi rojstni dan. Praznovanje si oglejte v aplikaciji.',
        ],

        'payment_required' => [
            'child' => 'Igra počaka na starša. Tvoja muca je na varnem in počiva.',
            'parent' => 'Brezplačni preizkus je končan. Muca varno čaka, dokler v aplikaciji ne odklenete 12-tedenskega izziva.',
            'parent_no_trial' => 'Muca varno čaka, dokler v aplikaciji ne odklenete 12-tedenskega izziva.',
            'parent_trial_ended' => 'Brezplačni teden je za vami. Poročilo vas čaka v aplikaciji, muca pa mirno spi, dokler ne nadaljujete izziva.',
            'child_trial_ended' => 'Muca spi in te čaka.',
        ],

        'trial_ending' => 'Jutri se konča brezplačni teden z muco. Poglejte, kako je šlo, in v aplikaciji nadaljujte 12-tedenski izziv.',
        'trial_follow_up' => 'Muca mirno spi in čaka. 12-tedenski izziv lahko nadaljujete v aplikaciji kadarkoli.',

        // M6-U02: opomnik 7. dan (samo starši, brez imen v besedilu).
        'upgrade_reminder' => 'Vaš otrok že 7 dni skrbi za muco. Je čas za pravi preizkus? V aplikaciji lahko z isto muco začnete 12-tedenski izziv.',
    ],

    // M6-U02 (FREE_PET_UPGRADE_SPEC U5 / D1, David 10. 11. 2026): prvih 7 dni brezplačnega ljubljenčka je šlo dobro.
    // Samo starši (»vi«); naslov je ime ljubljenčka (če ga ima), besedilo nikoli ne omenja ne ljubljenčka ne otroka. Brez cene.
    'upgrade_reminder' => 'Vaš otrok že 7 dni skrbi za kužka. Je čas za pravi preizkus? V aplikaciji lahko z istim kužkom začnete 12-tedenski izziv.',

    // M6-C03 (CHAPTERS_SPEC §2a, David 5. 12. 2026): otrok je poslal željo za naslednje poglavje. Samo starši (»vi«);
    // naslov je ime ljubljenčka (če ga ima), besedilo nikoli ne omenja otrokovega imena ne cene.
    'chapter_wish' => 'Vaš otrok si želi naslednje poglavje »Najstnik«. Več o njem najdete v aplikaciji.',
    'chapter_wish_3' => 'Vaš otrok si želi naslednje poglavje »Starost«. Več o njem najdete v aplikaciji.',

    // Šola, mejnik (David 28. 11. 2026): kuža se je prvič naučil ukaza. Samo starši; naslov je ime
    // ljubljenčka (če ga ima), besedilo nikoli ne omenja otroka. Imena ukazov = aplikacija (training.json).
    'command_learned' => [
        'body' => 'Kuža zna nov ukaz: »:command«!',
        // A stored row with an unknown command.
        'other' => 'Kuža zna nov ukaz!',
        'commands' => [
            'sit' => 'Sedi',
            'come' => 'Pridi',
            'place' => 'Prostor',
            'potty' => 'Lulat zunaj',
            'heel' => 'K nogi',
            'leave' => 'Pusti',
            'wait' => 'Počakaj',
        ],
    ],

    // M5-R18 / R20 (David 24. 10. 2026): novo obdobje opomnika staršu. Samo starši (»vi«);
    // naslov je ime ljubljenčka (če ga ima), besedilo nikoli.
    'care_reminder' => [
        'groomer_visit' => 'Čas je za obisk pri pasjem frizerju. Ko ga opravite, to potrdite v aplikaciji.',
        'bath' => 'Čas je za kopanje. Ko ga opravite, to potrdite v aplikaciji.',
    ],

    // M5-T13 (APP_REFINEMENT_SPEC §9, David 20. 10. 2026): ljubljenček je po formuli starosti
    // simulacije dopolnil 1 leto. Naslov je ime (če ga ima), besedilo nikoli. Staršem »vi«.
    'pet_birthday' => [
        'child' => 'Vse najboljše! Tvoj kuža je danes star 1 leto. Pridi praznovat!',
        'parent' => 'Kuža danes praznuje prvi rojstni dan. Praznovanje si oglejte v aplikaciji.',
    ],

    // M5-T06 (APP_REFINEMENT_SPEC §13, David 20. 10. 2026): priprava je končana. Naslov je ime
    // ljubljenčka (če ga ima), besedilo nikoli; spolno nevtralno (David 21. 10.) — nikjer ni omembe, kako se pripravlja. Staršem vikamo.
    'pet_ready' => [
        'child' => 'Vse je pripravljeno. Pridi pogledat!',
        'parent' => 'Vse je pripravljeno. Ljubljenček vas čaka v aplikaciji.',
    ],

    // M2-01d (CERTIFICATE_SPEC, David 2026-10-12): a child's challenge ended — parents only,
    // species-neutral (no cat text needed), no names.
    'challenge_completed' => [
        'certificate' => '12-tedenski izziv PetPrep vašega otroka je končan! V aplikaciji ustvarite certifikat odgovornosti.',
        'report' => '12-tedenski izziv PetPrep vašega otroka se je končal. Poročilo o izzivu vas čaka v aplikaciji.',
    ],

    // M6-W01 »Želje« (WISHES_API §6, David 27. 10. 2026): otrok si je zaželel stvar. Samo staršem, vikanje;
    // naslov je ime ljubljenčka (če ga ima), besedilo nikoli ne omenja imen. Stvari v tožilniku.
    'wish_created' => [
        'body' => 'Vaš otrok si želi :item.',
    ],
    'wish_items' => [
        'dog_bed' => 'posteljo',
        'cat_basket' => 'košaro',
        'dog_bowls' => 'skledi',
        'cat_bowls' => 'skledi',
        'dog_rope' => 'vrv za vlečenje',
        'dog_squeaky' => 'piskajočo igračo',
        'cat_mouse' => 'plišasto miško',
        'cat_feather' => 'palico s peresi',
        'dog_treats' => 'priboljške',
        'cat_treats' => 'priboljške',
        'other' => 'novo stvar',
    ],
    // M6-W03 (SHOP_SPEC §3 korak 4, David 3. 11. 2026): vsebina kupljene stvari je pripravljena. Samo
    // otrokom skrbnikom (tikanje); naslov je ime ljubljenčka (če ga ima), besedilo nikoli ne omenja imen.
    // Cel stavek za vsako stvar (brez sklanjanja).
    'item_ready' => [
        'dog_bed' => 'Nova postelja je tu. Pridi pogledat!',
        'cat_basket' => 'Nova košara je tu. Pridi pogledat!',
        'dog_bowls' => 'Novi skledi sta tu. Pridi pogledat!',
        'cat_bowls' => 'Novi skledi sta tu. Pridi pogledat!',
        'dog_rope' => 'Nova vrv za vlečenje je tu. Pridi pogledat!',
        'dog_squeaky' => 'Nova piskajoča igrača je tu. Pridi pogledat!',
        'cat_mouse' => 'Nova plišasta miška je tu. Pridi pogledat!',
        'cat_feather' => 'Nova palica s peresi je tu. Pridi pogledat!',
        'dog_treats' => 'Priboljški so tu. Pridi pogledat!',
        'cat_treats' => 'Priboljški so tu. Pridi pogledat!',
        'other' => 'Nekaj novega je tu. Pridi pogledat!',
    ],

    // M6-P04 »Moj pravi ljubljenček« (PHASE2_SPEC §6 P9): the parents' reminders for the family's
    // REAL pet. Parents only; title = the real pet's name; the body never names a child.
    'real_pet' => [
        'health_one' => 'Danes je na vrsti: :what.',
        'health_many' => 'Danes je na vrsti več opomnikov za zdravje (:count). Ko jih opravite, jih označite v aplikaciji.',
        'streak' => 'Niz :days dni zapored: nekaj današnjih nalog je še odprtih. Ko jih opravite, jih odkljukajte v aplikaciji.',
        'kinds' => [
            'vaccination' => 'cepljenje',
            'parasites' => 'zaščita pred zajedavci',
            'vet_check' => 'pregled pri veterinarju',
            'medication' => 'zdravilo',
            'grooming' => 'nega',
            'other' => 'opomnik za zdravje',
        ],
    ],
];
