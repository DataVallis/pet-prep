<?php

/*
|--------------------------------------------------------------------------
| Breed colours for the parent's colour picker (M5-R21, David 2026-10-14)
|--------------------------------------------------------------------------
|
| Per PAID breed (keyed by App\Enums\BreedType value) the coat colours a parent
| may pick for a new pet: `key` (stable id sent by the app, unique per breed),
| `value` (the exact `coat_color` option of config/breed_appearance.php — the
| DNA trait the AI media are generated from) and the picker labels `en` / `sl` / `de`.
|
| The list is EXACTLY the breed's `coat_color` options in breed_appearance.php
| (only colours the breed standard allows — never a colour the standard
| excludes); BreedColourSharedMediaTest keeps the two files in sync. Order = the
| appearance order (the most common colour first). Labels are short picker
| names, not breed facts. Free breeds (mutt, domestic cat) have no picker: they
| keep the shared look pool (M4-10).
|
*/

return [
    'border_collie' => [
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'tricolour', 'value' => 'black, white and tan tricolour', 'en' => 'Tricolour (black, white, tan)', 'sl' => 'Trobarven (črn, bel, rjavkast)', 'de' => 'Tricolor (schwarz, weiß, loh)'],
        ['key' => 'red-white', 'value' => 'red and white', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'blue-white', 'value' => 'blue and white', 'en' => 'Blue and white', 'sl' => 'Modro-bel', 'de' => 'Blau-weiß'],
        ['key' => 'blue-merle-white', 'value' => 'blue merle and white', 'en' => 'Blue merle and white', 'sl' => 'Modri merle z belo', 'de' => 'Blue Merle mit Weiß'],
        ['key' => 'red-merle-white', 'value' => 'red merle and white', 'en' => 'Red merle and white', 'sl' => 'Rdeči merle z belo', 'de' => 'Red Merle mit Weiß'],
        ['key' => 'sable-white', 'value' => 'sable and white', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
    ],
    'labrador_retriever' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'yellow', 'value' => 'yellow', 'en' => 'Yellow', 'sl' => 'Rumen', 'de' => 'Gelb'],
        ['key' => 'light-cream', 'value' => 'light cream yellow', 'en' => 'Light cream', 'sl' => 'Svetlo kremast', 'de' => 'Hellcreme'],
        ['key' => 'fox-red', 'value' => 'fox red yellow', 'en' => 'Fox red', 'sl' => 'Lisičje rdeč', 'de' => 'Fuchsrot'],
        ['key' => 'chocolate', 'value' => 'chocolate brown', 'en' => 'Chocolate', 'sl' => 'Čokoladno rjav', 'de' => 'Schokobraun'],
        ['key' => 'light-liver', 'value' => 'light liver brown', 'en' => 'Light liver', 'sl' => 'Svetlo jetrno rjav', 'de' => 'Hell-leberbraun'],
    ],
    'golden_retriever' => [
        ['key' => 'rich-gold', 'value' => 'rich gold', 'en' => 'Rich gold', 'sl' => 'Temno zlat', 'de' => 'Sattgold'],
        ['key' => 'light-gold', 'value' => 'light gold', 'en' => 'Light gold', 'sl' => 'Svetlo zlat', 'de' => 'Hellgold'],
        ['key' => 'deep-gold', 'value' => 'deep gold', 'en' => 'Deep gold', 'sl' => 'Globoko zlat', 'de' => 'Dunkelgold'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'pale-cream', 'value' => 'pale cream', 'en' => 'Pale cream', 'sl' => 'Bledo kremast', 'de' => 'Blasscreme'],
    ],
    'french_bulldog' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'light-fawn', 'value' => 'light fawn', 'en' => 'Light fawn', 'sl' => 'Svetlo plavo rjav', 'de' => 'Hellfalb'],
    ],
    'german_shepherd' => [
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black-gold', 'value' => 'black and gold', 'en' => 'Black and gold', 'sl' => 'Črn z zlatimi oznakami', 'de' => 'Schwarz-gold'],
        ['key' => 'sable', 'value' => 'sable', 'en' => 'Sable', 'sl' => 'Sobolji', 'de' => 'Zobel'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    'cavalier_king_charles_spaniel' => [
        ['key' => 'blenheim', 'value' => 'Blenheim (rich chestnut and pearly white)', 'en' => 'Blenheim (chestnut and white)', 'sl' => 'Blenheim (kostanjev z belo)', 'de' => 'Blenheim (kastanienrot und weiß)'],
        ['key' => 'tricolour', 'value' => 'tricolour (black, white and tan)', 'en' => 'Tricolour (black, white, tan)', 'sl' => 'Trobarven (črn, bel, rjavkast)', 'de' => 'Tricolor (schwarz, weiß, loh)'],
        ['key' => 'ruby', 'value' => 'ruby (whole rich red)', 'en' => 'Ruby (rich red)', 'sl' => 'Rubin (temno rdeč)', 'de' => 'Ruby (sattrot)'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
    ],
    'beagle' => [
        ['key' => 'tricolour', 'value' => 'tricolour (black, tan and white)', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
        ['key' => 'tan-white', 'value' => 'tan and white', 'en' => 'Tan and white', 'sl' => 'Rjavkasto-bel', 'de' => 'Loh mit Weiß'],
        ['key' => 'lemon-white', 'value' => 'lemon and white', 'en' => 'Lemon and white', 'sl' => 'Limonasto-bel', 'de' => 'Zitronengelb mit Weiß'],
        ['key' => 'red-white', 'value' => 'red and white', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
    ],
    'standard_poodle' => [
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'white', 'value' => 'solid white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'brown', 'value' => 'solid brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'grey', 'value' => 'solid grey', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
        ['key' => 'fawn', 'value' => 'solid fawn', 'en' => 'Fawn (apricot)', 'sl' => 'Plavo rjav (marelični)', 'de' => 'Falb (apricot)'],
    ],
    'dachshund' => [
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'chocolate-tan', 'value' => 'chocolate and tan', 'en' => 'Chocolate and tan', 'sl' => 'Čokoladen z rjavimi oznakami', 'de' => 'Schokobraun mit Loh'],
    ],
    'australian_shepherd' => [
        ['key' => 'blue-merle', 'value' => 'blue merle', 'en' => 'Blue merle', 'sl' => 'Modri merle', 'de' => 'Blue Merle'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'red-merle', 'value' => 'red merle', 'en' => 'Red merle', 'sl' => 'Rdeči merle', 'de' => 'Red Merle'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
    ],
    'havanese' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'havana-brown', 'value' => 'havana brown', 'en' => 'Havana brown', 'sl' => 'Havansko rjav', 'de' => 'Havannabraun'],
        ['key' => 'tobacco', 'value' => 'tobacco', 'en' => 'Tobacco', 'sl' => 'Tobačno rjav', 'de' => 'Tabakbraun'],
        ['key' => 'reddish-brown', 'value' => 'reddish brown', 'en' => 'Reddish brown', 'sl' => 'Rdečkasto rjav', 'de' => 'Rotbraun'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    'west_highland_white_terrier' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    'bernese_mountain_dog' => [
        ['key' => 'tricolour', 'value' => 'tricolour: jet black with rich tan on the cheeks, above the eyes, on the legs and chest, a symmetrical white blaze, white muzzle band and white chest', 'en' => 'Tricolour (black, rust, white)', 'sl' => 'Trobarven (črn, rjav, bel)', 'de' => 'Tricolor (schwarz, rost, weiß)'],
    ],
    'siberian_husky' => [
        ['key' => 'grey-white', 'value' => 'grey and white with a white face mask', 'en' => 'Grey and white', 'sl' => 'Sivo-bel', 'de' => 'Grau-weiß'],
        ['key' => 'black-white', 'value' => 'black and white with a white face mask', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'red-white', 'value' => 'red and white with a white face mask', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'agouti', 'value' => 'agouti', 'en' => 'Agouti (wild grey)', 'sl' => 'Agouti (divje siv)', 'de' => 'Agouti (wildgrau)'],
        ['key' => 'sable-white', 'value' => 'sable and white', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    'rottweiler' => [
        ['key' => 'black-tan', 'value' => 'black with clearly defined rich tan markings on the cheeks, muzzle, throat, chest, legs and above the eyes', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black-mahogany', 'value' => 'black with clearly defined mahogany markings on the cheeks, muzzle, throat, chest, legs and above the eyes', 'en' => 'Black and mahogany', 'sl' => 'Črn z mahagonijevimi oznakami', 'de' => 'Schwarz mit Mahagoni'],
    ],
    'bulldog' => [
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'fawn-brindle', 'value' => 'fawn brindle', 'en' => 'Fawn brindle', 'sl' => 'Plavo rjav tigrast', 'de' => 'Falb gestromt'],
    ],
    'german_shorthaired_pointer' => [
        ['key' => 'liver-roan', 'value' => 'liver roan (liver and white ticked) with a solid liver head and liver patches', 'en' => 'Liver roan', 'sl' => 'Jetrno rjav pikčast', 'de' => 'Braunschimmel'],
        ['key' => 'liver', 'value' => 'solid liver', 'en' => 'Liver', 'sl' => 'Jetrno rjav', 'de' => 'Leberbraun'],
        ['key' => 'liver-white-ticked', 'value' => 'liver and white ticked', 'en' => 'Liver and white ticked', 'sl' => 'Jetrno-bel pikčast', 'de' => 'Braun-weiß getüpfelt'],
        ['key' => 'black-roan', 'value' => 'black roan with a solid black head', 'en' => 'Black roan', 'sl' => 'Črn pikčast', 'de' => 'Schwarzschimmel'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    'yorkshire_terrier' => [
        ['key' => 'blue-tan', 'value' => 'dark steel blue body with rich bright tan head, chest and legs', 'en' => 'Steel blue and tan', 'sl' => 'Jekleno moder z rjavo', 'de' => 'Stahlblau mit Loh'],
    ],
    'cane_corso' => [
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'grey', 'value' => 'solid grey (blue)', 'en' => 'Grey (blue)', 'sl' => 'Siv (moder)', 'de' => 'Grau (blau)'],
        ['key' => 'black-brindle', 'value' => 'black brindle', 'en' => 'Black brindle', 'sl' => 'Črn tigrast', 'de' => 'Schwarz gestromt'],
        ['key' => 'grey-brindle', 'value' => 'grey (blue) brindle', 'en' => 'Grey brindle', 'sl' => 'Siv tigrast', 'de' => 'Grau gestromt'],
        ['key' => 'fawn', 'value' => 'fawn with a black mask not beyond the eyes', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'stag-red', 'value' => 'stag red with a dark mask', 'en' => 'Stag red', 'sl' => 'Jelenje rdeč', 'de' => 'Hirschrot'],
        ['key' => 'dark-wheat', 'value' => 'dark wheat', 'en' => 'Dark wheat', 'sl' => 'Temno pšeničen', 'de' => 'Dunkles Weizen'],
    ],
    'pembroke_welsh_corgi' => [
        ['key' => 'red-white', 'value' => 'red with white markings on legs, chest and neck', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'sable-white', 'value' => 'sable with white markings', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'fawn-white', 'value' => 'fawn with white markings', 'en' => 'Fawn and white', 'sl' => 'Plavo rjav z belo', 'de' => 'Falb mit Weiß'],
        ['key' => 'tricolour', 'value' => 'black and tan with white markings', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
    ],
    'dobermann' => [
        ['key' => 'black-rust', 'value' => 'black with clearly defined rust red tan markings', 'en' => 'Black and rust', 'sl' => 'Črn z rjastimi oznakami', 'de' => 'Schwarz mit Rost'],
        ['key' => 'brown-rust', 'value' => 'brown with clearly defined rust red tan markings', 'en' => 'Brown and rust', 'sl' => 'Rjav z rjastimi oznakami', 'de' => 'Braun mit Rost'],
    ],
    'boxer' => [
        ['key' => 'fawn', 'value' => 'golden to deer-red fawn with a black mask', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'brindle', 'value' => 'brindle (black stripes on fawn) with a black mask', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
    ],
    'miniature_schnauzer' => [
        ['key' => 'pepper-salt', 'value' => 'pepper and salt (banded grey) with a dark facial mask', 'en' => 'Pepper and salt', 'sl' => 'Poper in sol', 'de' => 'Pfeffer-Salz'],
        ['key' => 'black-silver', 'value' => 'black and silver', 'en' => 'Black and silver', 'sl' => 'Črno-srebrn', 'de' => 'Schwarz-silber'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    'shih_tzu' => [
        ['key' => 'gold-white', 'value' => 'gold and white', 'en' => 'Gold and white', 'sl' => 'Zlato-bel', 'de' => 'Gold mit Weiß'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'liver-white', 'value' => 'liver and white', 'en' => 'Liver and white', 'sl' => 'Jetrno-bel', 'de' => 'Braun-weiß'],
    ],
    'great_dane' => [
        ['key' => 'fawn', 'value' => 'fawn with a black mask', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'brindle', 'value' => 'brindle with a black mask', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'harlequin', 'value' => 'harlequin (white with torn black patches)', 'en' => 'Harlequin', 'sl' => 'Harlekin', 'de' => 'Harlekin'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'blue', 'value' => 'steel blue', 'en' => 'Steel blue', 'sl' => 'Jekleno moder', 'de' => 'Stahlblau'],
    ],
    'pomeranian' => [
        ['key' => 'orange', 'value' => 'bright self-coloured orange', 'en' => 'Orange', 'sl' => 'Oranžen', 'de' => 'Orange'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
    ],
    'boston_terrier' => [
        ['key' => 'brindle-white', 'value' => 'brindle and white', 'en' => 'Brindle and white', 'sl' => 'Tigrasto-bel', 'de' => 'Gestromt mit Weiß'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'seal-white', 'value' => 'seal and white', 'en' => 'Seal and white', 'sl' => 'Tjulnje rjav z belo', 'de' => 'Seal mit Weiß'],
    ],
    'miniature_american_shepherd' => [
        ['key' => 'blue-merle', 'value' => 'blue merle', 'en' => 'Blue merle', 'sl' => 'Modri merle', 'de' => 'Blue Merle'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'red-merle', 'value' => 'red merle', 'en' => 'Red merle', 'sl' => 'Rdeči merle', 'de' => 'Red Merle'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
    ],
    'chihuahua' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'chocolate', 'value' => 'chocolate', 'en' => 'Chocolate', 'sl' => 'Čokoladen', 'de' => 'Schokobraun'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'fawn-white', 'value' => 'fawn and white', 'en' => 'Fawn and white', 'sl' => 'Plavo rjav z belo', 'de' => 'Falb mit Weiß'],
    ],
    'english_springer_spaniel' => [
        ['key' => 'liver-white', 'value' => 'liver and white', 'en' => 'Liver and white', 'sl' => 'Jetrno-bel', 'de' => 'Braun-weiß'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'liver-white-tan', 'value' => 'liver and white with tan markings', 'en' => 'Liver, white and tan', 'sl' => 'Jetrno-bel z rjavimi oznakami', 'de' => 'Braun, weiß und loh'],
        ['key' => 'black-white-tan', 'value' => 'black and white with tan markings', 'en' => 'Black, white and tan', 'sl' => 'Črno-bel z rjavimi oznakami', 'de' => 'Schwarz, weiß und loh'],
    ],
    'shetland_sheepdog' => [
        ['key' => 'sable-white', 'value' => 'sable and white (golden sable with a white collar, frill, chest, legs and tail tip)', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'tricolour', 'value' => 'tricolour (black with tan markings and a white collar, frill, chest, legs and tail tip)', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
        ['key' => 'blue-merle', 'value' => 'blue merle (silvery blue marbled with black, with white and tan markings)', 'en' => 'Blue merle', 'sl' => 'Modri merle', 'de' => 'Blue Merle'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
    ],
    'brittany' => [
        ['key' => 'orange-white', 'value' => 'orange and white (clear white with bright orange patches)', 'en' => 'Orange and white', 'sl' => 'Oranžno-bel', 'de' => 'Orange-weiß'],
        ['key' => 'liver-white', 'value' => 'liver and white (clear white with liver-brown patches)', 'en' => 'Liver and white', 'sl' => 'Jetrno-bel', 'de' => 'Braun-weiß'],
        ['key' => 'orange-roan', 'value' => 'orange roan (white finely ticked with orange)', 'en' => 'Orange roan', 'sl' => 'Oranžni roan', 'de' => 'Orangeschimmel'],
        ['key' => 'liver-roan', 'value' => 'liver roan', 'en' => 'Liver roan', 'sl' => 'Jetrni roan', 'de' => 'Braunschimmel'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'tricolour', 'value' => 'tricolour (black and white with orange markings over the eyes, on the muzzle, legs and chest)', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
    ],
    'american_cocker_spaniel' => [
        ['key' => 'buff', 'value' => 'buff (solid light golden cream)', 'en' => 'Buff', 'sl' => 'Svetlo zlato kremast', 'de' => 'Sandgelb'],
        ['key' => 'black', 'value' => 'black (solid black)', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'black-tan', 'value' => 'black and tan (black with small tan points over the eyes, on the muzzle, chest and legs)', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'red', 'value' => 'red (solid deep red)', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'chocolate', 'value' => 'chocolate (solid brown)', 'en' => 'Chocolate', 'sl' => 'Čokoladno rjav', 'de' => 'Schokobraun'],
        ['key' => 'black-white', 'value' => 'black and white parti-colour', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'red-white', 'value' => 'red and white parti-colour', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'tricolour', 'value' => 'tricolour (black and white with tan points)', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
    ],
    // M5-R10-38: FCI S313 "Only fawn with black overlay and with black mask."; AKC S315 "rich fawn to mahogany".
    'belgian_malinois' => [
        ['key' => 'fawn', 'value' => 'fawn with black overlay (black-tipped hairs) and a pronounced black mask', 'en' => 'Fawn with black mask', 'sl' => 'Plav s črno masko', 'de' => 'Falb mit schwarzer Maske'],
        ['key' => 'mahogany', 'value' => 'mahogany with black overlay (black-tipped hairs) and a pronounced black mask', 'en' => 'Mahogany with black mask', 'sl' => 'Mahagonij s črno masko', 'de' => 'Mahagoni mit schwarzer Maske'],
    ],
    // M5-R10-39: FCI S320 "Generally black, white and tan (tri-colour); lemon and white (bi-colour)".
    'basset_hound' => [
        ['key' => 'tricolour', 'value' => 'black, white and tan tricolour', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
        ['key' => 'lemon-white', 'value' => 'lemon and white bicolour', 'en' => 'Lemon and white', 'sl' => 'Limonasto-bel', 'de' => 'Zitronengelb mit Weiß'],
    ],
    // M5-R10-40: FCI S327 "Various shades of russet gold and dark sandy gold (semmelgelb)."
    'hungarian_vizsla' => [
        ['key' => 'russet-gold', 'value' => 'russet gold', 'en' => 'Russet gold', 'sl' => 'Rdečkasto zlat', 'de' => 'Rotgold'],
        ['key' => 'dark-sandy-gold', 'value' => 'dark sandy gold', 'en' => 'Dark sandy gold', 'sl' => 'Temno peščeno zlat', 'de' => 'Dunkles Sandgold'],
    ],
    // M5-R10-41: AKC S343 "Solid colors are black, liver or shades of red." + parti-colours / roans with white
    // (AKC S343, FCI S336). Never merle.
    'english_cocker_spaniel' => [
        ['key' => 'golden', 'value' => 'golden (solid golden red)', 'en' => 'Golden', 'sl' => 'Zlat', 'de' => 'Golden'],
        ['key' => 'black', 'value' => 'black (solid black)', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'liver', 'value' => 'liver (solid chocolate brown)', 'en' => 'Liver', 'sl' => 'Čokoladno rjav', 'de' => 'Leberbraun'],
        ['key' => 'black-tan', 'value' => 'black and tan (black with tan markings over the eyes, on the muzzle, chest and legs)', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'blue-roan', 'value' => 'blue roan (black and white roaned)', 'en' => 'Blue roan', 'sl' => 'Modro mešan', 'de' => 'Blauschimmel'],
        ['key' => 'orange-roan', 'value' => 'orange roan (orange and white roaned)', 'en' => 'Orange roan', 'sl' => 'Oranžno mešan', 'de' => 'Orangeschimmel'],
        ['key' => 'black-white', 'value' => 'black and white parti-colour', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'tricolour', 'value' => 'tricolour (black and white with tan markings)', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
    ],
    // M5-R10-42: FCI S346 "Colour: Pure white, a pale ivory tinge is permitted."; AKC S349 "Color, pure white."
    'maltese' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-43: FCI S354 "Silver, apricot, fawn or black." (fawn / apricot / silver with the black mask).
    'pug' => [
        ['key' => 'fawn', 'value' => 'fawn with a black mask and black ears', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'apricot', 'value' => 'apricot with a black mask and black ears', 'en' => 'Apricot', 'sl' => 'Marelični', 'de' => 'Apricot'],
        ['key' => 'silver', 'value' => 'silver with a black mask and black ears', 'en' => 'Silver', 'sl' => 'Srebrn', 'de' => 'Silber'],
    ],
    // M5-R10-44: FCI S364 sable / tricolour / blue merle; RKC S366 "Sable and white, Tricolour and Blue Merle."
    'rough_collie' => [
        ['key' => 'sable-white', 'value' => 'sable and white', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'tricolour', 'value' => 'tricolour (black with tan markings and white)', 'en' => 'Tricolour', 'sl' => 'Trobarven', 'de' => 'Tricolor'],
        ['key' => 'blue-merle-white', 'value' => 'blue merle and white', 'en' => 'Blue merle and white', 'sl' => 'Modri merle z belo', 'de' => 'Blue Merle mit Weiß'],
    ],
    // M5-R10-45: FCI S371 "Apricot, fawn or brindle."; AKC S373 dark mask.
    'mastiff' => [
        ['key' => 'fawn', 'value' => 'fawn with a dark mask, dark ears and a black nose', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'apricot', 'value' => 'apricot with a dark mask, dark ears and a black nose', 'en' => 'Apricot', 'sl' => 'Marelični', 'de' => 'Apricot'],
        ['key' => 'brindle', 'value' => 'brindle with a dark mask, dark ears and a black nose', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
    ],
    // M5-R10-46: FCI S377 "Colour: Red, black and tan, sesame, black sesame, red sesame."; AKC S380 (always with urajiro).
    'shiba_inu' => [
        ['key' => 'red', 'value' => 'red with cream-white urajiro on the muzzle sides, cheeks, throat, chest, belly and inner legs', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-tan', 'value' => 'black and tan with cream-white urajiro on the muzzle sides, cheeks, throat, chest, belly and inner legs', 'en' => 'Black and tan', 'sl' => 'Črn s porjavelimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'sesame', 'value' => 'sesame (black-tipped hairs on a red background) with cream-white urajiro on the muzzle sides, cheeks, throat, chest, belly and inner legs', 'en' => 'Sesame', 'sl' => 'Sezamov', 'de' => 'Sesam'],
    ],
    // M5-R10-47: FCI S385 / RKC S388 / AKC S389 "Light wheaten to red wheaten." (uniform colour; red wheaten = portrait).
    'rhodesian_ridgeback' => [
        ['key' => 'red-wheaten', 'value' => 'red wheaten, uniform colour, at most a little white on the chest and toes', 'en' => 'Red wheaten', 'sl' => 'Rdeče pšenični', 'de' => 'Rotweizen'],
        ['key' => 'light-wheaten', 'value' => 'light wheaten, uniform colour, at most a little white on the chest and toes', 'en' => 'Light wheaten', 'sl' => 'Svetlo pšenični', 'de' => 'Hellweizen'],
    ],
    // M5-R10-48: FCI S396 "All colours are admitted on a coat with a white background." / AKC-approved S399 "white with patches of any color(s)" (red = portrait).
    'papillon' => [
        ['key' => 'red-white', 'value' => 'white with red patches, colour covering both ears and over both eyes, white blaze', 'en' => 'White and red', 'sl' => 'Belo-rdeč', 'de' => 'Weiß-rot'],
        ['key' => 'sable-white', 'value' => 'white with sable patches, colour covering both ears and over both eyes, white blaze', 'en' => 'White and sable', 'sl' => 'Belo-sobolj', 'de' => 'Weiß mit Zobel'],
        ['key' => 'tricolour', 'value' => 'tricolour: white with black patches and tan markings, colour covering both ears and over both eyes, white blaze', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'black-white', 'value' => 'white with black patches, colour covering both ears and over both eyes, white blaze', 'en' => 'White and black', 'sl' => 'Belo-črn', 'de' => 'Weiß-schwarz'],
        ['key' => 'lemon-white', 'value' => 'white with lemon patches, colour covering both ears and over both eyes, white blaze', 'en' => 'White and lemon', 'sl' => 'Belo-limonast', 'de' => 'Weiß mit Zitronengelb'],
    ],
    // M5-R10-49: RKC standard S403 "Black, white, various shades of brown, black and white, brown and white." (black = portrait).
    'portuguese_water_dog' => [
        ['key' => 'black', 'value' => 'solid black with a black nose', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'black-white', 'value' => 'black with white on the chin, chest and feet, black nose', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'brown', 'value' => 'brown with a liver nose', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'brown-white', 'value' => 'brown with white on the chin, chest and feet, liver nose', 'en' => 'Brown and white', 'sl' => 'Rjavo-bel', 'de' => 'Braun-weiß'],
        ['key' => 'white', 'value' => 'white with a black nose', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-50: FCI S410 "Pure white." (adult).
    'bichon_frise' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-51: FCI S420 "Color: Negro, blanco y negro y castaño." (AKC S421 gray not used).
    'newfoundland' => [
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'landseer', 'value' => 'white and black (Landseer): white body with a black head and white blaze, black saddle and black rump', 'en' => 'Landseer (white and black)', 'sl' => 'Landseer (belo-črn)', 'de' => 'Landseer (weiß-schwarz)'],
        ['key' => 'brown', 'value' => 'solid brown (chocolate to bronze)', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
    ],
    // M5-R10-52: FCI S428 "Black spotted variety with black spots, liver spotted variety with brown spots."
    'dalmatian' => [
        ['key' => 'black-spotted', 'value' => 'pure white with round, clearly defined black spots', 'en' => 'Black-spotted', 'sl' => 'Črno pikast', 'de' => 'Schwarz gefleckt'],
        ['key' => 'liver-spotted', 'value' => 'pure white with round, clearly defined liver (brown) spots', 'en' => 'Liver-spotted', 'sl' => 'Rjavo pikast', 'de' => 'Braun gefleckt'],
    ],
    // M5-R10-53: KC standard S436 — Blue (speckled / mottled, head markings) and Red Speckle.
    'australian_cattle_dog' => [
        ['key' => 'blue-speckled', 'value' => 'blue speckled with black and tan markings on the head', 'en' => 'Blue speckled', 'sl' => 'Modro pegast', 'de' => 'Blau gesprenkelt'],
        ['key' => 'red-speckle', 'value' => 'even red speckle with darker red markings on the head', 'en' => 'Red speckle', 'sl' => 'Rdeče pegast', 'de' => 'Rot gesprenkelt'],
    ],
    // M5-R10-54: KC standard S443 "Any colour or mixture of colours, except merle." — common standard colours.
    'whippet' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'blue', 'value' => 'blue (grey)', 'en' => 'Blue', 'sl' => 'Moder (siv)', 'de' => 'Blau'],
        ['key' => 'fawn-white', 'value' => 'fawn and white parti-colour', 'en' => 'Fawn and white', 'sl' => 'Plavo rjav z belo', 'de' => 'Falb mit Weiß'],
        ['key' => 'brindle-white', 'value' => 'white with brindle patches', 'en' => 'Brindle and white', 'sl' => 'Tigrasto-bel', 'de' => 'Gestromt mit Weiß'],
    ],
    // M5-R10-55: FCI standard S449 — steel grey with liver patches (preferred), liver roan, solid liver, white and
    // liver, white and orange; never black (AKC S451, UKC S452).
    'wirehaired_pointing_griffon' => [
        ['key' => 'steel-grey-liver', 'value' => 'steel grey with brown (liver) patches', 'en' => 'Steel grey with liver', 'sl' => 'Jekleno siv z jetrno rjavimi lisami', 'de' => 'Stahlgrau mit Braun'],
        ['key' => 'liver-roan', 'value' => 'liver roan', 'en' => 'Liver roan', 'sl' => 'Jetrni roan', 'de' => 'Braunschimmel'],
        ['key' => 'liver', 'value' => 'solid liver (brown)', 'en' => 'Liver', 'sl' => 'Jetrno rjav', 'de' => 'Leberbraun'],
        ['key' => 'liver-white', 'value' => 'white and brown (liver)', 'en' => 'Liver and white', 'sl' => 'Jetrno-bel', 'de' => 'Braun-weiß'],
        ['key' => 'orange-white', 'value' => 'white and orange', 'en' => 'Orange and white', 'sl' => 'Oranžno-bel', 'de' => 'Orange-weiß'],
    ],
    // M5-R10-56: FCI standard No. 263 S458 — brown, sedge, deadgrass (self-coloured preferred, no colour preferred over
    // another); never black, no white except a small spot on the chest or toes.
    'chesapeake_bay_retriever' => [
        ['key' => 'brown', 'value' => 'solid brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'sedge', 'value' => 'solid sedge (reddish gold)', 'en' => 'Sedge', 'sl' => 'Rdečkasto zlat', 'de' => 'Riedgrasfarben'],
        ['key' => 'deadgrass', 'value' => 'solid deadgrass (straw to dull tan)', 'en' => 'Deadgrass', 'sl' => 'Barve suhe trave', 'de' => 'Strohfarben'],
    ],
    // M5-R10-57: FCI standard No. 212 S464 — pure white, cream, white and biscuit (never beige, no other colour).
    'samoyed' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Krem', 'de' => 'Creme'],
        ['key' => 'white-biscuit', 'value' => 'white and biscuit', 'en' => 'White and biscuit', 'sl' => 'Belo-piškotni', 'de' => 'Weiß mit Biskuit'],
    ],
    // M5-R10-58: Kennel Club standard S473 — black, wheaten, brindle of any shade (no other colour).
    'scottish_terrier' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'wheaten', 'value' => 'wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
    ],
    // M5-R10-59: FCI standard No. 99 S478 — silver, roe or mouse grey (grey only, never blue or brown).
    'weimaraner' => [
        ['key' => 'silver-grey', 'value' => 'silver grey', 'en' => 'Silver grey', 'sl' => 'Srebrno siv', 'de' => 'Silbergrau'],
        ['key' => 'roe-grey', 'value' => 'roe grey', 'en' => 'Roe grey', 'sl' => 'Srnje siv', 'de' => 'Rehgrau'],
        ['key' => 'mouse-grey', 'value' => 'mouse grey', 'en' => 'Mouse grey', 'sl' => 'Mišje siv', 'de' => 'Mausgrau'],
    ],
    // M5-R10-60: Kennel Club standard S485 — black, blue, cream, fawn, red, white, or any of these broken with white
    // (never merle, brindle or tan markings).
    'italian_greyhound' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Rumenorjav', 'de' => 'Falb'],
        ['key' => 'blue', 'value' => 'blue grey', 'en' => 'Blue grey', 'sl' => 'Modrosiv', 'de' => 'Blaugrau'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'fawn-white', 'value' => 'fawn broken with white', 'en' => 'Fawn and white', 'sl' => 'Rumenorjavo-bel', 'de' => 'Falb mit Weiß'],
    ],
    // M5-R10-61: Royal Kennel Club standard S494 / FCI S491, S493 — pure black, pepper and salt, black and silver
    // ("Any other colour or combination of colours unacceptable.").
    'giant_schnauzer' => [
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'pepper-salt', 'value' => 'pepper and salt (banded grey) with a dark facial mask', 'en' => 'Pepper and salt', 'sl' => 'Poper in sol', 'de' => 'Pfeffer-Salz'],
        ['key' => 'black-silver', 'value' => 'black and silver', 'en' => 'Black and silver', 'sl' => 'Črno-srebrn', 'de' => 'Schwarz-silber'],
    ],
    // M5-R10-62: FCI standard S501 — black and tan, liver and tan, red.
    'bloodhound' => [
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Rjav s črnim sedlom', 'de' => 'Schwarz mit Loh'],
        ['key' => 'liver-tan', 'value' => 'liver and tan', 'en' => 'Liver and tan', 'sl' => 'Jetrno-rjav', 'de' => 'Braun mit Loh'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
    ],
    // M5-R10-63: FCI standard S507 — any colour; the game offers red fawn with a black mask, pinto, brindle, white.
    'akita' => [
        ['key' => 'fawn', 'value' => 'red fawn with a black mask', 'en' => 'Red fawn', 'sl' => 'Rdečkasto plav', 'de' => 'Rotfalb'],
        ['key' => 'pinto', 'value' => 'pinto (white with large, evenly placed patches on the head and body)', 'en' => 'Pinto', 'sl' => 'Lisast', 'de' => 'Pinto (gescheckt)'],
        ['key' => 'brindle', 'value' => 'brindle with a black mask', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'white', 'value' => 'solid white with no mask', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-64: FCI standard S514 — blue merle, brindle, red, sable, tricolour with brindle / red points;
    // white only as markings (never predominating).
    'cardigan_welsh_corgi' => [
        ['key' => 'red-white', 'value' => 'red with white markings on neck, chest and legs', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'brindle-white', 'value' => 'brindle with white markings', 'en' => 'Brindle and white', 'sl' => 'Tigrast z belo', 'de' => 'Gestromt mit Weiß'],
        ['key' => 'sable-white', 'value' => 'sable with white markings', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'blue-merle', 'value' => 'blue merle with white markings', 'en' => 'Blue merle', 'sl' => 'Modro marmoriran', 'de' => 'Blue Merle'],
        ['key' => 'tricolour-brindle', 'value' => 'tricolour with brindle points', 'en' => 'Tricolour, brindle points', 'sl' => 'Trobarven s tigrastimi oznakami', 'de' => 'Tricolor, gestromte Abzeichen'],
        ['key' => 'tricolour-red', 'value' => 'tricolour with red points', 'en' => 'Tricolour, red points', 'sl' => 'Trobarven z rdečimi oznakami', 'de' => 'Tricolor, rote Abzeichen'],
    ],
    // M5-R10-65: colours every standard read accepts (RKC S522, FCI S520, AKC S523) — liver roan, liver and white,
    // solid liver; never black, solid black or tricolour.
    'german_wirehaired_pointer' => [
        ['key' => 'liver-roan', 'value' => 'liver roan with solid liver patches and a liver head', 'en' => 'Liver roan', 'sl' => 'Rjavo-sivkast', 'de' => 'Braunschimmel'],
        ['key' => 'liver-white', 'value' => 'liver and white', 'en' => 'Liver and white', 'sl' => 'Rjavo-bel', 'de' => 'Braun-weiß'],
        ['key' => 'liver', 'value' => 'solid liver', 'en' => 'Liver', 'sl' => 'Rjav', 'de' => 'Leberbraun'],
    ],
    // M5-R10-66: RKC S530 / FCI S528 — red mantle, white with red patches, red-brindle and white; never solid white,
    // solid red, black, merle or tricolour.
    'saint_bernard' => [
        ['key' => 'red-white', 'value' => 'red mantle with white markings on the muzzle, blaze, collar, chest, feet and tail tip and a dark mask', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'white-red', 'value' => 'white with red patches', 'en' => 'White with red patches', 'sl' => 'Bel z rdečimi lisami', 'de' => 'Weiß mit roten Platten'],
        ['key' => 'brindle-white', 'value' => 'red-brindle and white', 'en' => 'Red brindle and white', 'sl' => 'Rdeče tigrasto-bel', 'de' => 'Rot gestromt mit Weiß'],
    ],
    // M5-R10-67: FCI S537 / RKC S539 — white, red, fawn, black, blue, any of these with white, any shade of brindle (with
    // or without white); never black and tan or liver.
    'staffordshire_bull_terrier' => [
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'brindle-white', 'value' => 'brindle and white', 'en' => 'Brindle and white', 'sl' => 'Tigrasto-bel', 'de' => 'Gestromt mit Weiß'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'blue', 'value' => 'blue', 'en' => 'Blue', 'sl' => 'Moder', 'de' => 'Blau'],
        ['key' => 'red-white', 'value' => 'red and white', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'blue-white', 'value' => 'blue and white', 'en' => 'Blue and white', 'sl' => 'Modro-bel', 'de' => 'Blau-weiß'],
        ['key' => 'fawn-white', 'value' => 'fawn and white', 'en' => 'Fawn and white', 'sl' => 'Plavo-bel', 'de' => 'Falb mit Weiß'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-68: FCI S546 / RKC S548 — body saddle black or grizzle, all other parts tan; any other colour unacceptable.
    'airedale_terrier' => [
        ['key' => 'black-tan', 'value' => 'black saddle and tan', 'en' => 'Black and tan', 'sl' => 'Rjav s črnim sedlom', 'de' => 'Schwarz mit Loh'],
        ['key' => 'grizzle-tan', 'value' => 'grizzle saddle and tan', 'en' => 'Grizzle and tan', 'sl' => 'Rjav s sivim sedlom', 'de' => 'Grizzle mit Loh'],
    ],
    // M5-R10-70: FCI S558 — white must predominate with black and/or tan markings.
    'russell_terrier' => [
        ['key' => 'white-tan', 'value' => 'white with tan markings', 'en' => 'White and tan', 'sl' => 'Bel z rjavimi lisami', 'de' => 'Weiß mit Loh'],
        ['key' => 'tricolour', 'value' => 'white with black and tan markings', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'white-black', 'value' => 'white with black markings', 'en' => 'White and black', 'sl' => 'Bel s črnimi lisami', 'de' => 'Weiß-schwarz'],
    ],
    // M5-R10-71: FCI S566 — any shade of brindle, fawn or red, always with a black muzzle (mask).
    'bullmastiff' => [
        ['key' => 'fawn', 'value' => 'fawn with a black mask', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'red', 'value' => 'red with a black mask', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'brindle', 'value' => 'brindle with a black mask', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
    ],
    // M5-R10-72: FCI S571 — any colour or combination of colours except merle; three common Hairless skin colourings,
    // each with white / cream crest, socks and plume.
    'chinese_crested' => [
        ['key' => 'pink-spotted', 'value' => 'pink skin with dark grey spots and white crest, socks and plume', 'en' => 'Pink with dark spots', 'sl' => 'Rožnat s temnimi pegami', 'de' => 'Rosa mit dunklen Flecken'],
        ['key' => 'slate', 'value' => 'solid dark slate-grey skin with white crest, socks and plume', 'en' => 'Dark slate', 'sl' => 'Temno skrilasto siv', 'de' => 'Dunkles Schiefergrau'],
        ['key' => 'pink', 'value' => 'solid pink skin with cream crest, socks and plume', 'en' => 'Pink', 'sl' => 'Rožnat', 'de' => 'Rosa'],
    ],
    // M5-R10-73: FCI S577 — various shades of red or orange, white only on the tail tip, feet, chest and blaze.
    'nova_scotia_duck_tolling_retriever' => [
        ['key' => 'red-white', 'value' => 'red with a white blaze, white chest, white feet and a white tail tip', 'en' => 'Red with white markings', 'sl' => 'Rdeč z belimi oznakami', 'de' => 'Rot mit weißen Abzeichen'],
        ['key' => 'orange-white', 'value' => 'orange with a white blaze, white chest, white feet and a white tail tip', 'en' => 'Orange with white markings', 'sl' => 'Oranžen z belimi oznakami', 'de' => 'Orange mit weißen Abzeichen'],
        ['key' => 'red', 'value' => 'solid red with lighter feathering and no white', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
    ],
    // M5-R10-75: KC standard S584 — cream, wheaten, red, grey or nearly black, brindling acceptable, dark ears and muzzle.
    'cairn_terrier' => [
        ['key' => 'wheaten', 'value' => 'wheaten with darker ears and muzzle', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
        ['key' => 'red', 'value' => 'red with darker ears and muzzle', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'cream', 'value' => 'cream with darker ears and muzzle', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'grey', 'value' => 'grey with darker ears and muzzle', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
        ['key' => 'brindle', 'value' => 'grey brindle with darker ears and muzzle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'nearly-black', 'value' => 'nearly black (dark grey brindle)', 'en' => 'Nearly black', 'sl' => 'Skoraj črn', 'de' => 'Fast schwarz'],
    ],
    // M5-R10-76: FCI-Standard N° 11 (S590) — white; coloured: brindle (preferred), black brindle, red, fawn, tricolour.
    'bull_terrier' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'brindle', 'value' => 'brindle, the colour predominating over any white markings', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black-brindle', 'value' => 'black brindle, the colour predominating over any white markings', 'en' => 'Black brindle', 'sl' => 'Črno tigrast', 'de' => 'Schwarz gestromt'],
        ['key' => 'red', 'value' => 'red, the colour predominating over any white markings', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'fawn', 'value' => 'fawn, the colour predominating over any white markings', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'tricolour', 'value' => 'tricolour (black, tan and white), the colour predominating', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
    ],
    // M5-R10-77: FCI-Standard N° 185 (S594) — self-coloured red (deer red to dark red brown); black and tan.
    'miniature_pinscher' => [
        ['key' => 'red', 'value' => 'self-coloured deer red (red to reddish-brown)', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-tan', 'value' => 'lacquer black with red-brown markings (black and tan)', 'en' => 'Black and tan', 'sl' => 'Črn s porjavelimi oznakami', 'de' => 'Schwarz mit Loh'],
    ],
    // M5-R10-78: FCI-Standard N° 137 (S599) — white, or white with badger / wolf-grey / pale yellow / orange patches.
    'pyrenean_mountain_dog' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'white-badger', 'value' => 'white with badger (grey-brown) patches on the head and ears', 'en' => 'White with badger patches', 'sl' => 'Bel z jazbečastimi lisami', 'de' => 'Weiß mit Dachsflecken'],
        ['key' => 'white-grey', 'value' => 'white with wolf-grey patches on the head and ears', 'en' => 'White with grey patches', 'sl' => 'Bel s sivimi lisami', 'de' => 'Weiß mit grauen Flecken'],
        ['key' => 'white-yellow', 'value' => 'white with pale yellow patches on the head and ears', 'en' => 'White with pale yellow patches', 'sl' => 'Bel z bledo rumenimi lisami', 'de' => 'Weiß mit hellgelben Flecken'],
        ['key' => 'white-orange', 'value' => 'white with orange patches on the head and ears', 'en' => 'White with orange patches', 'sl' => 'Bel z oranžnimi lisami', 'de' => 'Weiß mit orangen Flecken'],
    ],
    // M5-R10-79: RKC standard S611 — one colour, "A good clear wheaten."
    'soft_coated_wheaten_terrier' => [
        ['key' => 'wheaten', 'value' => 'clear wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
    ],
    // M5-R10-80: FCI-Standard N° 160 S616 — "Grey, Brindle, Red, Black, Pure White, Fawn, and Wheaten" (same order as the
    // appearance block; grey first = the portrait default).
    'irish_wolfhound' => [
        ['key' => 'grey', 'value' => 'grey', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
        ['key' => 'grey-brindle', 'value' => 'grey brindle', 'en' => 'Grey brindle', 'sl' => 'Sivo tigrast', 'de' => 'Grau gestromt'],
        ['key' => 'wheaten', 'value' => 'wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Rumenorjav', 'de' => 'Falb'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'white', 'value' => 'pure white', 'en' => 'Pure white', 'sl' => 'Čisto bel', 'de' => 'Reinweiß'],
    ],
    // M5-R10-81: FCI-Standard N° 286 S626 — "Any colour, solid, particolour, or patched is permissible;" → brindle, blue, black
    // (PetMD S628; same order as the appearance block; brindle first = the portrait default).
    'american_staffordshire_terrier' => [
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'blue', 'value' => 'blue', 'en' => 'Blue', 'sl' => 'Moder', 'de' => 'Blau'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-82: FCI-Standard N° 298 S631 / RKC S633 colour list (same order as the appearance block; brown roan first = the
    // portrait default); never black.
    'lagotto_romagnolo' => [
        ['key' => 'brown-roan', 'value' => 'brown roan (white finely flecked with brown)', 'en' => 'Brown roan', 'sl' => 'Rjavi roan', 'de' => 'Braunschimmel'],
        ['key' => 'off-white', 'value' => 'solid off-white', 'en' => 'Off-white', 'sl' => 'Belkast', 'de' => 'Cremeweiß'],
        ['key' => 'white-brown', 'value' => 'white with brown patches', 'en' => 'White with brown patches', 'sl' => 'Bel z rjavimi lisami', 'de' => 'Weiß mit braunen Flecken'],
        ['key' => 'white-orange', 'value' => 'white with orange patches', 'en' => 'White with orange patches', 'sl' => 'Bel z oranžnimi lisami', 'de' => 'Weiß mit orangen Flecken'],
        ['key' => 'orange-roan', 'value' => 'orange roan (white finely flecked with orange)', 'en' => 'Orange roan', 'sl' => 'Oranžni roan', 'de' => 'Orangeschimmel'],
        ['key' => 'brown', 'value' => 'solid brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'orange', 'value' => 'solid orange', 'en' => 'Orange', 'sl' => 'Oranžen', 'de' => 'Orange'],
    ],
    // M5-R10-83: FCI-Standard N° 243 S638 colour list (same order as the appearance block; grey and white first = the
    // portrait default); never blue eyes.
    'alaskan_malamute' => [
        ['key' => 'grey-white', 'value' => 'grey and white with a grey cap and white face markings', 'en' => 'Grey and white', 'sl' => 'Sivo-bel', 'de' => 'Grau-weiß'],
        ['key' => 'black-white', 'value' => 'black and white with a dark cap and white face markings', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'sable-white', 'value' => 'sable and white with white face markings', 'en' => 'Sable and white', 'sl' => 'Sobolji z belo', 'de' => 'Zobel mit Weiß'],
        ['key' => 'red-white', 'value' => 'red and white with white face markings and a brown nose', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'white', 'value' => 'all white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-84: FCI-Standard N° 43 S643 / AKC standard S645 colour list (same order as the appearance block; red and white
    // first = the portrait default).
    'basenji' => [
        ['key' => 'red-white', 'value' => 'chestnut red and white with white feet, chest and tail tip', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'black-white', 'value' => 'black and white with white feet, chest and tail tip', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'tricolour', 'value' => 'black, tan and white tricolour with tan markings on the muzzle and cheeks', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
        ['key' => 'brindle-white', 'value' => 'brindle (black stripes on chestnut red) and white with white feet, chest and tail tip', 'en' => 'Brindle and white', 'sl' => 'Tigrast z belo', 'de' => 'Gestromt mit Weiß'],
    ],
    // M5-R10-85: AKC standard S650 pied colour list (same order as the appearance block; black, tan and white first = the
    // portrait default).
    'rat_terrier' => [
        ['key' => 'black-tan-white', 'value' => 'black, tan and white tricolour pied: large black patches with tan points on the cheeks, eyebrows and legs on a white body', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
        ['key' => 'red-white', 'value' => 'red and white pied: large deep red patches on a white body', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'chocolate-tan-white', 'value' => 'chocolate, tan and white pied: large chocolate-brown patches with tan points on a white body and a brown nose', 'en' => 'Chocolate, tan and white', 'sl' => 'Čokoladno-rjavkasto-bel', 'de' => 'Schokobraun, loh und weiß'],
        ['key' => 'black-white', 'value' => 'black and white pied: large black patches on a white body', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'apricot-white', 'value' => 'apricot and white pied: large apricot patches on a white body', 'en' => 'Apricot and white', 'sl' => 'Marelično-bel', 'de' => 'Apricot mit Weiß'],
        ['key' => 'lemon-white', 'value' => 'lemon and white pied: large pale lemon-yellow patches on a white body', 'en' => 'Lemon and white', 'sl' => 'Limonasto-bel', 'de' => 'Zitronengelb mit Weiß'],
        ['key' => 'blue-tan-white', 'value' => 'blue, tan and white pied: large slate blue-grey patches with tan points on a white body', 'en' => 'Blue, tan and white', 'sl' => 'Modro-rjavkasto-bel', 'de' => 'Blau, loh und weiß'],
        ['key' => 'fawn-white', 'value' => 'fawn and white pied: large fawn patches on a white body', 'en' => 'Fawn and white', 'sl' => 'Plavo-bel', 'de' => 'Falb mit Weiß'],
    ],
    // M5-R10-86: FCI-Standard N° 58 (S653) — tricolour only (the portrait default).
    'greater_swiss_mountain_dog' => [
        ['key' => 'tricolour', 'value' => 'tricolour: black main colour with symmetrical rich tan markings above the eyes, on the cheeks, forechest and legs and a white blaze, muzzle, chest, feet and tail tip', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
    ],
    // M5-R10-87: FCI-Standard N° 309 (S663) — any solid colour except white; fawn = the portrait default.
    'shar_pei' => [
        ['key' => 'fawn', 'value' => 'solid fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'red', 'value' => 'solid red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'cream', 'value' => 'solid cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'chocolate', 'value' => 'solid chocolate brown', 'en' => 'Chocolate', 'sl' => 'Čokoladno rjav', 'de' => 'Schokobraun'],
        ['key' => 'blue', 'value' => 'solid blue (dilute slate blue-grey)', 'en' => 'Blue', 'sl' => 'Moder (modro siv)', 'de' => 'Blau'],
    ],
    // M5-R10-88: KC breed standard (S671) "Clear red, black, or black and rich tan, without white markings."; red = the
    // portrait default (the only FCI N° 80 colour, S669).
    'brussels_griffon' => [
        ['key' => 'red', 'value' => 'clear red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-tan', 'value' => 'black and rich tan, no white markings', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black', 'value' => 'solid black, no white markings', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-89: FCI-Standard N° 120 (S675) "Rich chestnut with no trace of black; white on chest, throat, and toes." — the
    // only standard colour (= the portrait default).
    'irish_setter' => [
        ['key' => 'chestnut', 'value' => 'rich chestnut red with no black (at most a small white mark on the chest or toes)', 'en' => 'Rich chestnut', 'sl' => 'Kostanjevo rdeč', 'de' => 'Sattes Kastanienbraun'],
    ],
    // M5-R10-90: FCI-St. N°331 (S682) "Whole body should be one colour. Can be from fawn to wolf sable." with a black mask —
    // fawn first (= the portrait default).
    'anatolian_shepherd_dog' => [
        ['key' => 'fawn', 'value' => 'one-coloured fawn with a black mask and dark ears', 'en' => 'Fawn with black mask', 'sl' => 'Plav s črno masko', 'de' => 'Falb mit schwarzer Maske'],
        ['key' => 'wolf-sable', 'value' => 'one-coloured wolf sable with a black mask and dark ears', 'en' => 'Wolf sable with black mask', 'sl' => 'Volčje siv s črno masko', 'de' => 'Wolfszobel mit schwarzer Maske'],
    ],
    // M5-R10-91: KC breed standard (S692) "All colours and markings are permissible and of equal merit." — eight common colours
    // (never albino, liver or merle); red-gold with a black mask first (= the portrait default).
    'pekingese' => [
        ['key' => 'red-gold', 'value' => 'red-gold with a black mask', 'en' => 'Red-gold with black mask', 'sl' => 'Rdeče zlat s črno masko', 'de' => 'Rotgold mit schwarzer Maske'],
        ['key' => 'fawn', 'value' => 'fawn with a black mask', 'en' => 'Fawn with black mask', 'sl' => 'Plav s črno masko', 'de' => 'Falb mit schwarzer Maske'],
        ['key' => 'sable', 'value' => 'sable with a black mask', 'en' => 'Sable with black mask', 'sl' => 'Sobolji s črno masko', 'de' => 'Zobel mit schwarzer Maske'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
        ['key' => 'white', 'value' => 'white with black nose and eye rims', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'parti-colour', 'value' => 'parti-colour, white with evenly broken coloured patches', 'en' => 'Parti-colour', 'sl' => 'Lisast (bel z barvnimi lisami)', 'de' => 'Parti-color (gescheckt)'],
    ],
    // M5-R10-92: FCI-Standard N° 205 (S696) "Whole coloured black, red, blue, fawn, cream or white, frequently shaded but not
    // in patches or parti-coloured" — six standard colours; red first (= the portrait default).
    'chow_chow' => [
        ['key' => 'red', 'value' => 'solid red, light golden to deep red, frequently shaded', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'cream', 'value' => 'solid cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'fawn', 'value' => 'solid fawn', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'blue', 'value' => 'solid blue (slate grey)', 'en' => 'Blue', 'sl' => 'Moder (skrilasto siv)', 'de' => 'Blau'],
        ['key' => 'white', 'value' => 'solid white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-93: FCI-Standard N° 16 (S703) "Any shade of grey, grizzle or blue." with a white head, neck, forequarters and
    // underbelly — three standard colours; grey first (= the portrait default).
    'old_english_sheepdog' => [
        ['key' => 'grey-white', 'value' => 'grey body and hindquarters with a white head, neck, forequarters and underbelly', 'en' => 'Grey and white', 'sl' => 'Sivo-bel', 'de' => 'Grau-weiß'],
        ['key' => 'blue-white', 'value' => 'blue body and hindquarters with a white head, neck, forequarters and underbelly', 'en' => 'Blue and white', 'sl' => 'Modro-bel', 'de' => 'Blau-weiß'],
        ['key' => 'grizzle-white', 'value' => 'grizzle body and hindquarters with a white head, neck, forequarters and underbelly', 'en' => 'Grizzle and white', 'sl' => 'Sivo prošarano-bel', 'de' => 'Grizzle mit Weiß'],
    ],
    // M5-R10-94: FCI-Standard N° 97 (S246) "Colour: Wolfsspitz/Keeshond: Grey-shaded." — the only standard colour.
    'keeshond' => [
        ['key' => 'grey-shaded', 'value' => 'grey-shaded: silver-grey with black hair tips, dark muzzle and ears, pencilled spectacles around the eyes, lighter mane and shoulder ring, silver-grey legs, black tail tip', 'en' => 'Grey-shaded (wolf grey)', 'sl' => 'Volčje siv', 'de' => 'Grau schattiert (wolfsgrau)'],
    ],
    // M5-R10-95: FCI-Standard N° 182 (S712) "pepper and salt" / "Pure black with black undercoat." — never black and silver
    // (Miniature / Giant only). Keys, values and labels as the Miniature / Giant Schnauzer.
    'standard_schnauzer' => [
        ['key' => 'pepper-salt', 'value' => 'pepper and salt (banded grey) with a dark facial mask', 'en' => 'Pepper and salt', 'sl' => 'Poper in sol', 'de' => 'Pfeffer-Salz'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-96: FCI-Standard N° 283 (S722) "Ground colour: White." — the only standard colour.
    'coton_de_tulear' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-97: FCI-Standard N° 2 (S730) — the six standard colours, same order and values as breed_appearance.php.
    'english_setter' => [
        ['key' => 'blue-belton', 'value' => 'blue belton (white evenly flecked with black)', 'en' => 'Blue belton', 'sl' => 'Modri belton', 'de' => 'Blue Belton'],
        ['key' => 'orange-belton', 'value' => 'orange belton (white evenly flecked with orange)', 'en' => 'Orange belton', 'sl' => 'Oranžni belton', 'de' => 'Orange Belton'],
        ['key' => 'blue-belton-tan', 'value' => 'tricolour (blue belton with tan markings)', 'en' => 'Tricolour (blue belton and tan)', 'sl' => 'Tribarven (modri belton z rjavim)', 'de' => 'Tricolor (Blue Belton mit Loh)'],
        ['key' => 'lemon-belton', 'value' => 'lemon belton (white evenly flecked with lemon)', 'en' => 'Lemon belton', 'sl' => 'Limonin belton', 'de' => 'Lemon Belton'],
        ['key' => 'liver-belton', 'value' => 'liver belton (white evenly flecked with liver)', 'en' => 'Liver belton', 'sl' => 'Jetrni belton', 'de' => 'Liver Belton'],
        ['key' => 'liver-belton-tan', 'value' => 'tricolour (liver belton with tan markings)', 'en' => 'Tricolour (liver belton and tan)', 'sl' => 'Tribarven (jetrni belton z rjavim)', 'de' => 'Tricolor (Liver Belton mit Loh)'],
    ],
    // M5-R10-98: FCI-Standard N° 227 (S738) — the ten standard colours, same order and values as breed_appearance.php.
    'lhasa_apso' => [
        ['key' => 'golden', 'value' => 'golden', 'en' => 'Golden', 'sl' => 'Zlat', 'de' => 'Golden'],
        ['key' => 'sandy', 'value' => 'sandy', 'en' => 'Sandy', 'sl' => 'Peščen', 'de' => 'Sandfarben'],
        ['key' => 'honey', 'value' => 'honey', 'en' => 'Honey', 'sl' => 'Medeno rjav', 'de' => 'Honigfarben'],
        ['key' => 'dark-grizzle', 'value' => 'dark grizzle', 'en' => 'Dark grizzle', 'sl' => 'Temno sivkast', 'de' => 'Dunkles Grizzle'],
        ['key' => 'slate', 'value' => 'slate grey', 'en' => 'Slate', 'sl' => 'Skrilasto siv', 'de' => 'Schiefergrau'],
        ['key' => 'smoke', 'value' => 'smoke grey', 'en' => 'Smoke', 'sl' => 'Dimast', 'de' => 'Rauchfarben'],
        ['key' => 'parti-colour', 'value' => 'parti-colour (white with coloured patches)', 'en' => 'Parti-colour', 'sl' => 'Dvobarven', 'de' => 'Parti-color (gescheckt)'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
    ],
    // M5-R10-100: FCI-Standard N° 116 (S755) — self-coloured fawn, same order and values as breed_appearance.php.
    'dogue_de_bordeaux' => [
        ['key' => 'mahogany-brown-mask', 'value' => 'mahogany fawn with a brown mask', 'en' => 'Mahogany, brown mask', 'sl' => 'Mahagonij, rjava maska', 'de' => 'Mahagoni, braune Maske'],
        ['key' => 'fawn-black-mask', 'value' => 'fawn with a black mask', 'en' => 'Fawn, black mask', 'sl' => 'Plavo rjav, črna maska', 'de' => 'Falb, schwarze Maske'],
        ['key' => 'fawn-no-mask', 'value' => 'fawn without a mask', 'en' => 'Fawn, no mask', 'sl' => 'Plavo rjav, brez maske', 'de' => 'Falb, ohne Maske'],
        ['key' => 'isabella', 'value' => 'pale isabella fawn', 'en' => 'Isabella', 'sl' => 'Izabela', 'de' => 'Isabell'],
    ],
    // M5-R10-101: FCI-Standard N° 121 (S761) "Black or liver only." — same order and values as breed_appearance.php.
    'flat_coated_retriever' => [
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'liver', 'value' => 'solid liver', 'en' => 'Liver', 'sl' => 'Jetrno rjav', 'de' => 'Leberbraun'],
    ],
    // M5-R10-102: FCI-Standard N° 10 (S768) "Red, wheaten, grizzle and tan, or blue and tan." — same order and values as breed_appearance.php.
    'border_terrier' => [
        ['key' => 'grizzle-tan', 'value' => 'grizzle and tan', 'en' => 'Grizzle and tan', 'sl' => 'Sivkasto-rjavkast', 'de' => 'Grizzle mit Loh'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'wheaten', 'value' => 'wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
        ['key' => 'blue-tan', 'value' => 'blue and tan', 'en' => 'Blue and tan', 'sl' => 'Modro-rjavkast', 'de' => 'Blau mit Loh'],
    ],
    // M5-R10-103: FCI-Standard N° 145 (S783) lion yellow, red, reddish brown, sandy — always with a black mask; same order and values as breed_appearance.php.
    'leonberger' => [
        ['key' => 'lion-yellow', 'value' => 'lion yellow with a black mask', 'en' => 'Lion yellow', 'sl' => 'Levje rumen', 'de' => 'Löwengelb'],
        ['key' => 'red', 'value' => 'red with a black mask', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'red-brown', 'value' => 'reddish brown with a black mask', 'en' => 'Reddish brown', 'sl' => 'Rdečkasto rjav', 'de' => 'Rotbraun'],
        ['key' => 'sandy', 'value' => 'sandy cream with a black mask', 'en' => 'Sandy', 'sl' => 'Peščen', 'de' => 'Sandfarben'],
    ],
    // M5-R10-104: RKC standard (S788) / FCI Standard N° 44 (S790) / AKC (S792) black and tan, harlequin; same order and values as breed_appearance.php.
    'beauceron' => [
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjavkast', 'de' => 'Schwarz mit Loh'],
        ['key' => 'harlequin', 'value' => 'harlequin (black and grey patches with tan markings)', 'en' => 'Harlequin', 'sl' => 'Harlekin', 'de' => 'Harlekin'],
    ],
    // M5-R10-105: FCI Standard No 191 via KUSA (S797) grey, brindle, overlaid with black, uniform black; same order and values as breed_appearance.php.
    'bouvier_des_flandres' => [
        ['key' => 'grey-brindle', 'value' => 'dark grey brindle', 'en' => 'Dark grey brindle', 'sl' => 'Temno siv tigrast', 'de' => 'Dunkelgrau gestromt'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black-brindle', 'value' => 'brindle overlaid with black', 'en' => 'Black-overlaid brindle', 'sl' => 'Tigrast s črnim nadihom', 'de' => 'Schwarz überzogen gestromt'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-106: FCI Standard No 193 (S802) any colour from white to black except brown, blue, isabella and dilutes; same order and values as breed_appearance.php.
    'borzoi' => [
        ['key' => 'white-red', 'value' => 'white with red patches', 'en' => 'White with red patches', 'sl' => 'Bel z rdečimi lisami', 'de' => 'Weiß mit roten Platten'],
        ['key' => 'white', 'value' => 'solid white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'sable', 'value' => 'red sable', 'en' => 'Red sable', 'sl' => 'Rdeče sobolji', 'de' => 'Rotzobel'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjavkast', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black', 'value' => 'solid black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-107: RKC breed standard (S806) "Black and white or red and white. Never tricolour."; same order and values as breed_appearance.php.
    'japanese_chin' => [
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'red-white', 'value' => 'red and white', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
    ],
    // M5-R10-108: FCI-Standard N° 72 (S812) "All shades of red, wheaten, black and tan or grizzle."; same order and values as breed_appearance.php.
    'norwich_terrier' => [
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'wheaten', 'value' => 'wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
        ['key' => 'grizzle', 'value' => 'grizzle', 'en' => 'Grizzle', 'sl' => 'Sivkast', 'de' => 'Grizzle'],
    ],
    // M5-R10-109: FCI-Standard N° 359 (S819) white; coloured — brindle, black brindle, red, fawn, tricolour; same order and values as breed_appearance.php.
    'miniature_bull_terrier' => [
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'brindle', 'value' => 'brindle, the colour predominating over any white markings', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black-brindle', 'value' => 'black brindle, the colour predominating over any white markings', 'en' => 'Black brindle', 'sl' => 'Črno tigrast', 'de' => 'Schwarz gestromt'],
        ['key' => 'red', 'value' => 'red, the colour predominating over any white markings', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'fawn', 'value' => 'fawn, the colour predominating over any white markings', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'tricolour', 'value' => 'tricolour (black, tan and white), the colour predominating', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
    ],
    // M5-R10-110: FCI-Standard N° 83 (S825) "Totally black."; same order and values as breed_appearance.php.
    'schipperke' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-111: FCI standard 15 (S831) "Only fawn with black overlay or grey with black overlay, with black mask"; same order
    // and values as breed_appearance.php.
    'belgian_tervuren' => [
        ['key' => 'fawn', 'value' => 'fawn with black overlay (black-tipped hairs) and a pronounced black mask', 'en' => 'Fawn with black mask', 'sl' => 'Plav s črno masko', 'de' => 'Falb mit schwarzer Maske'],
        ['key' => 'grey', 'value' => 'grey with black overlay (black-tipped hairs) and a pronounced black mask', 'en' => 'Grey with black mask', 'sl' => 'Siv s črno masko', 'de' => 'Grau mit schwarzer Maske'],
    ],
    // M5-R10-112: AKC standard (S835) — tri-colour, white chocolate and tan, white and tan, white and black; same order and
    // values as breed_appearance.php.
    'toy_fox_terrier' => [
        ['key' => 'tricolour', 'value' => 'tricolour: predominantly white body, black head with sharply defined tan markings on the cheeks, lips and eye dots', 'en' => 'Tricolour (white, black, tan)', 'sl' => 'Trobarven (bel, črn, rjavkast)', 'de' => 'Tricolor (weiß, schwarz, loh)'],
        ['key' => 'chocolate-tan-white', 'value' => 'white, chocolate and tan: predominantly white body, chocolate-brown head with tan markings and a self-coloured brown nose', 'en' => 'White, chocolate and tan', 'sl' => 'Belo-čokoladno-rjavkast', 'de' => 'Weiß, schokobraun und loh'],
        ['key' => 'tan-white', 'value' => 'white and tan: predominantly white body with a tan head', 'en' => 'White and tan', 'sl' => 'Belo-rjavkast', 'de' => 'Weiß mit Loh'],
        ['key' => 'black-white', 'value' => 'white and black: predominantly white body with a black head', 'en' => 'White and black', 'sl' => 'Belo-črn', 'de' => 'Weiß-schwarz'],
    ],
    // M5-R10-113: FCI-Standard N° 6 (S841) — the one standard colour, same value as breed_appearance.php.
    'gordon_setter' => [
        ['key' => 'black-tan', 'value' => 'black and tan (deep coal black with chestnut-red tan markings)', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
    ],
    // M5-R10-114: FCI-Standard N° 228 (S849) "All colours, except merle" — same values / order as breed_appearance.php.
    'afghan_hound' => [
        ['key' => 'gold-black-mask', 'value' => 'golden with a black mask', 'en' => 'Golden with a black mask', 'sl' => 'Zlat s črno masko', 'de' => 'Golden mit schwarzer Maske'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'red-black-mask', 'value' => 'red with a black mask', 'en' => 'Red with a black mask', 'sl' => 'Rdeč s črno masko', 'de' => 'Rot mit schwarzer Maske'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'blue', 'value' => 'blue (slate grey)', 'en' => 'Blue', 'sl' => 'Moder', 'de' => 'Blau'],
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
    ],
    // M5-R10-115: FCI-Standard N° 236 (S855) blue and tan only — same value as breed_appearance.php.
    'australian_silky_terrier' => [
        ['key' => 'blue-tan', 'value' => 'silver blue and tan: silver to slate blue body with rich tan legs and face, a silver or fawn topknot', 'en' => 'Blue and tan', 'sl' => 'Modro-rjavkast', 'de' => 'Blau mit Loh'],
    ],
    // M5-R10-116: FCI-Standard N° 339 (S864) white with tan, lemon or black markings, or any combination — same values as breed_appearance.php.
    'parson_russell_terrier' => [
        ['key' => 'white-tan', 'value' => 'white with tan markings', 'en' => 'White and tan', 'sl' => 'Bel z rjavimi lisami', 'de' => 'Weiß mit Loh'],
        ['key' => 'tricolour', 'value' => 'white with black and tan markings', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'white-lemon', 'value' => 'white with lemon markings', 'en' => 'White and lemon', 'sl' => 'Bel z limonastimi lisami', 'de' => 'Weiß mit Zitronengelb'],
        ['key' => 'white-black', 'value' => 'white with black markings', 'en' => 'White and black', 'sl' => 'Bel s črnimi lisami', 'de' => 'Weiß-schwarz'],
    ],
    // M5-R10-117: FCI-Standard N° 169 (S871) white predominates with black, black and tan or tan markings — same values as breed_appearance.php.
    'wire_fox_terrier' => [
        ['key' => 'tricolour', 'value' => 'white with black and tan markings', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'white-tan', 'value' => 'white with tan markings', 'en' => 'White and tan', 'sl' => 'Bel z rjavimi lisami', 'de' => 'Weiß mit Loh'],
        ['key' => 'white-black', 'value' => 'white with black markings', 'en' => 'White and black', 'sl' => 'Bel s črnimi lisami', 'de' => 'Weiß-schwarz'],
    ],
    // M5-R10-119: FCI-Standard N° 71 (S888) jet black and rich mahogany tan — the only standard colour; same value as breed_appearance.php.
    'manchester_terrier' => [
        ['key' => 'black-tan', 'value' => 'jet black and rich mahogany tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
    ],
    // M5-R10-121: FCI-Standard N° 209 (S904) — the named standard colours, same order and values as breed_appearance.php.
    'tibetan_terrier' => [
        ['key' => 'golden', 'value' => 'golden', 'en' => 'Golden', 'sl' => 'Zlat', 'de' => 'Golden'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'grey-smoke', 'value' => 'grey or smoke', 'en' => 'Grey or smoke', 'sl' => 'Siv ali dimast', 'de' => 'Grau oder rauchfarben'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'parti-colour', 'value' => 'parti-colour (white with coloured patches)', 'en' => 'Parti-colour', 'sl' => 'Dvobarven', 'de' => 'Parti-color (gescheckt)'],
        ['key' => 'tricolour', 'value' => 'tricolour (black, white and tan)', 'en' => 'Tricolour (black, white, tan)', 'sl' => 'Trobarven (črn, bel, rjavkast)', 'de' => 'Tricolor (schwarz, weiß, loh)'],
    ],
    // M5-R10-122: FCI-Standard N° 158 (S912 / S913) — six of the named standard colours, same order and values as breed_appearance.php.
    'greyhound' => [
        ['key' => 'brindle', 'value' => 'brindle', 'en' => 'Brindle', 'sl' => 'Tigrast', 'de' => 'Gestromt'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'blue', 'value' => 'blue (grey)', 'en' => 'Blue', 'sl' => 'Moder (siv)', 'de' => 'Blau'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black-white', 'value' => 'white with black patches', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
    ],
    // M5-R10-123: FCI-Standard N° 234 (S924) — six of the named standard skin colours, same order and values as breed_appearance.php.
    'xoloitzcuintli' => [
        ['key' => 'black', 'value' => 'solid black skin', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'slate-grey', 'value' => 'solid slate-grey skin', 'en' => 'Slate grey', 'sl' => 'Skrilasto siv', 'de' => 'Schiefergrau'],
        ['key' => 'reddish', 'value' => 'solid reddish skin', 'en' => 'Reddish', 'sl' => 'Rdečkast', 'de' => 'Rötlich'],
        ['key' => 'liver', 'value' => 'solid liver (chocolate brown) skin', 'en' => 'Liver', 'sl' => 'Jetrno rjav', 'de' => 'Leberbraun'],
        ['key' => 'bronze', 'value' => 'solid bronze skin', 'en' => 'Bronze', 'sl' => 'Bronast', 'de' => 'Bronze'],
        ['key' => 'blonde', 'value' => 'solid blonde (light golden) skin', 'en' => 'Blonde', 'sl' => 'Svetlo zlat', 'de' => 'Blond'],
    ],
    // M5-R10-124: FCI-Standard N° 165 (S935) — the five standard colours, same order and values as breed_appearance.php.
    'spinone_italiano' => [
        ['key' => 'orange-white', 'value' => 'white with orange markings', 'en' => 'White and orange', 'sl' => 'Belo-oranžen', 'de' => 'Weiß-orange'],
        ['key' => 'brown-roan', 'value' => 'brown roan', 'en' => 'Brown roan', 'sl' => 'Rjavo lisast', 'de' => 'Braunschimmel'],
        ['key' => 'brown-white', 'value' => 'white with brown markings', 'en' => 'White and brown', 'sl' => 'Belo-rjav', 'de' => 'Weiß-braun'],
        ['key' => 'orange-roan', 'value' => 'orange roan', 'en' => 'Orange roan', 'sl' => 'Oranžno lisast', 'de' => 'Orangeschimmel'],
        ['key' => 'white', 'value' => 'pure white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-125: FCI-Standard N° 1 (S943) — the four usual colours, same order and values as breed_appearance.php.
    'pointer' => [
        ['key' => 'liver-white', 'value' => 'liver and white', 'en' => 'Liver and white', 'sl' => 'Rjavo-bel', 'de' => 'Braun-weiß'],
        ['key' => 'orange-white', 'value' => 'orange and white', 'en' => 'Orange and white', 'sl' => 'Oranžno-bel', 'de' => 'Orange-weiß'],
        ['key' => 'lemon-white', 'value' => 'lemon and white', 'en' => 'Lemon and white', 'sl' => 'Limonasto-bel', 'de' => 'Zitronengelb mit Weiß'],
        ['key' => 'black-white', 'value' => 'black and white', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
    ],
    // M5-R10-126: FCI-Standard N° 238 (S949) — the seven standard colours, same order and values as breed_appearance.php.
    'mudi' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Rumenorjav', 'de' => 'Falb'],
        ['key' => 'blue', 'value' => 'ash (blue)', 'en' => 'Ash (blue)', 'sl' => 'Pepelnat (moder)', 'de' => 'Aschgrau (blau)'],
        ['key' => 'liver', 'value' => 'liver (brown)', 'en' => 'Liver', 'sl' => 'Rjav', 'de' => 'Leberbraun'],
        ['key' => 'isabella', 'value' => 'ash-brown (isabella)', 'en' => 'Ash-brown', 'sl' => 'Pepelnato rjav', 'de' => 'Aschbraun'],
        ['key' => 'blue-merle', 'value' => 'blue merle (cifra)', 'en' => 'Merle (cifra)', 'sl' => 'Marmoriran (cifra)', 'de' => 'Merle (Cifra)'],
    ],
    // M5-R10-127: FCI-Standard N°78 (S955) "Black and tan for preference, or black grizzle and tan" — same order and values as breed_appearance.php.
    'welsh_terrier' => [
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black-grizzle-tan', 'value' => 'black grizzle and tan', 'en' => 'Black grizzle and tan', 'sl' => 'Črno-sivkast z rjavimi oznakami', 'de' => 'Schwarz-Grizzle mit Loh'],
    ],
    // M5-R10-128: FCI-Standard N° 242 (S960) "Grey, of various shades." — the only colour; same value as breed_appearance.php.
    'norwegian_elkhound' => [
        ['key' => 'grey', 'value' => 'grey', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
    ],
    // M5-R10-129: UKC standard (S968) parti-coloured skin — four skins built from the UKC colours (black, chocolate, tan);
    // same order and values as breed_appearance.php (never albino / merle, S967).
    'american_hairless_terrier' => [
        ['key' => 'pink-black-spots', 'value' => 'parti-coloured: pink skin with black spots', 'en' => 'Pink with black spots', 'sl' => 'Rožnat s črnimi pegami', 'de' => 'Rosa mit schwarzen Flecken'],
        ['key' => 'pink-chocolate-spots', 'value' => 'parti-coloured: pink skin with chocolate (brown) spots', 'en' => 'Pink with chocolate spots', 'sl' => 'Rožnat s čokoladnimi pegami', 'de' => 'Rosa mit schokobraunen Flecken'],
        ['key' => 'grey-pink-patches', 'value' => 'parti-coloured: dark grey skin with pink patches', 'en' => 'Dark grey with pink patches', 'sl' => 'Temno siv z rožnatimi lisami', 'de' => 'Dunkelgrau mit rosa Flecken'],
        ['key' => 'pink-tan-spots', 'value' => 'parti-coloured: pink skin with tan spots', 'en' => 'Pink with tan spots', 'sl' => 'Rožnat z rjavkastimi pegami', 'de' => 'Rosa mit lohfarbenen Flecken'],
    ],
    // M5-R10-130: FCI-Standard N° 231 (S980) — all colours except merle; six common colours, same order and values as
    // breed_appearance.php.
    'tibetan_spaniel' => [
        ['key' => 'golden', 'value' => 'golden', 'en' => 'Golden', 'sl' => 'Zlat', 'de' => 'Golden'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'sable', 'value' => 'sable', 'en' => 'Sable', 'sl' => 'Sobolji', 'de' => 'Zobel'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-131: FCI-Standard N° 327 (S985) — black, or black with intermingling grey hair; same order and values as
    // breed_appearance.php.
    'black_russian_terrier' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'black-grey', 'value' => 'black with intermingling grey hairs', 'en' => 'Black with grey hairs', 'sl' => 'Črn s sivimi dlakami', 'de' => 'Schwarz mit grauen Haaren'],
    ],
    // M5-R10-132: FCI-Standard N° 197 (S993) — grey, black, brown, fawn, deep fawn; same order and values as breed_appearance.php.
    'neapolitan_mastiff' => [
        ['key' => 'grey', 'value' => 'grey', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'mahogany', 'value' => 'brown (mahogany)', 'en' => 'Mahogany', 'sl' => 'Mahagonij', 'de' => 'Mahagoni'],
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plav', 'de' => 'Falb'],
        ['key' => 'deep-fawn', 'value' => 'deep fawn (red deer)', 'en' => 'Deep fawn', 'sl' => 'Temno plav', 'de' => 'Dunkelfalb'],
    ],
    // M5-R10-133: FCI-Standard N° 189 (S1003) "All colours are permitted." — six common colours; same order and values as breed_appearance.php.
    'finnish_lapphund' => [
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'wolf-sable', 'value' => 'wolf-sable (grey sable)', 'en' => 'Wolf sable', 'sl' => 'Volčje siv', 'de' => 'Wolfszobel'],
        ['key' => 'sable', 'value' => 'sable', 'en' => 'Sable', 'sl' => 'Sobolji', 'de' => 'Zobel'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Krem', 'de' => 'Creme'],
    ],
    // M5-R10-134: FCI-Standard N° 272 (S1010) "All shades of red, wheaten, black and tan or grizzle."; same order and values as breed_appearance.php.
    'norfolk_terrier' => [
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'wheaten', 'value' => 'wheaten', 'en' => 'Wheaten', 'sl' => 'Pšenično rumen', 'de' => 'Weizenfarben'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črno-rjav', 'de' => 'Schwarz mit Loh'],
        ['key' => 'grizzle', 'value' => 'grizzle', 'en' => 'Grizzle', 'sl' => 'Sivkast', 'de' => 'Grizzle'],
    ],
    // M5-R10-135: FCI standard 15 (S831) Groenendael "Only uniform black."; same order and value as breed_appearance.php.
    'belgian_sheepdog' => [
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
    ],
    // M5-R10-136: FCI-Standard N° 202 (S1023) — the five standard colours, same order and values as breed_appearance.php.
    'bracco_italiano' => [
        ['key' => 'orange-white', 'value' => 'white with orange markings', 'en' => 'White and orange', 'sl' => 'Belo-oranžen', 'de' => 'Weiß-orange'],
        ['key' => 'brown-white', 'value' => 'white with brown markings', 'en' => 'White and brown', 'sl' => 'Belo-rjav', 'de' => 'Weiß-braun'],
        ['key' => 'orange-roan', 'value' => 'orange roan', 'en' => 'Orange roan', 'sl' => 'Oranžno lisast', 'de' => 'Orangeschimmel'],
        ['key' => 'brown-roan', 'value' => 'brown roan', 'en' => 'Brown roan', 'sl' => 'Rjavo lisast', 'de' => 'Braunschimmel'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-137: FCI-Standard N° 184 (S1030) black and tan / self-coloured red; same order and values as breed_appearance.php.
    'german_pinscher' => [
        ['key' => 'black-tan', 'value' => 'lacquer black with red-brown markings (black and tan)', 'en' => 'Black and tan', 'sl' => 'Črn s porjavelimi oznakami', 'de' => 'Schwarz mit Loh'],
        ['key' => 'red', 'value' => 'self-coloured deer red (red to dark red-brown)', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
    ],
    // M5-R10-138: FCI-Standard N°9 (S1035) blue / liver / sandy, with or without tan; same order and values as breed_appearance.php.
    'bedlington_terrier' => [
        ['key' => 'blue', 'value' => 'blue (slate blue-grey to silvery blue)', 'en' => 'Blue', 'sl' => 'Moder', 'de' => 'Blau'],
        ['key' => 'liver', 'value' => 'liver (warm brown)', 'en' => 'Liver', 'sl' => 'Jetrno rjav', 'de' => 'Leberbraun'],
        ['key' => 'sandy', 'value' => 'sandy (light fawn)', 'en' => 'Sandy', 'sl' => 'Peščen', 'de' => 'Sandfarben'],
        ['key' => 'blue-tan', 'value' => 'blue with tan markings (blue and tan)', 'en' => 'Blue and tan', 'sl' => 'Moder s porjavelimi oznakami', 'de' => 'Blau mit Loh'],
        ['key' => 'liver-tan', 'value' => 'liver with tan markings (liver and tan)', 'en' => 'Liver and tan', 'sl' => 'Jetrno rjav s porjavelimi oznakami', 'de' => 'Braun mit Loh'],
        ['key' => 'sandy-tan', 'value' => 'sandy with tan markings (sandy and tan)', 'en' => 'Sandy and tan', 'sl' => 'Peščen s porjavelimi oznakami', 'de' => 'Sandfarben mit Loh'],
    ],
    // M5-R10-139: FCI-Standard N° 3 (S1043) blue of any shade, with or without black points (AKC S1045 deep slate to light blue
    // grey); same order and values as breed_appearance.php.
    'kerry_blue_terrier' => [
        ['key' => 'blue', 'value' => 'blue (blue-grey)', 'en' => 'Blue', 'sl' => 'Moder', 'de' => 'Blau'],
        ['key' => 'blue-black-points', 'value' => 'blue with black points (darker muzzle, head, ears, tail and feet)', 'en' => 'Blue with black points', 'sl' => 'Moder s črnimi odtenki', 'de' => 'Blau mit schwarzen Abzeichen'],
        ['key' => 'deep-slate-blue', 'value' => 'deep slate blue', 'en' => 'Deep slate blue', 'sl' => 'Temno skrilasto moder', 'de' => 'Tiefes Schieferblau'],
        ['key' => 'light-blue-grey', 'value' => 'light blue grey', 'en' => 'Light blue-grey', 'sl' => 'Svetlo modrosiv', 'de' => 'Hell-blaugrau'],
    ],
    // M5-R10-140: FCI-Standard N° 139 (S1051) whole-coloured red, red wheaten or yellow red; same order and values as
    // breed_appearance.php.
    'irish_terrier' => [
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'red-wheaten', 'value' => 'red wheaten', 'en' => 'Red wheaten', 'sl' => 'Rdeče pšeničen', 'de' => 'Rotweizen'],
        ['key' => 'yellow-red', 'value' => 'yellow red', 'en' => 'Yellow red', 'sl' => 'Rumeno rdeč', 'de' => 'Gelbrot'],
    ],
    // M5-R10-141: Bluetick Coonhound standard (S1061) dark blue thickly mottled with black spots, with or without tan
    // markings; same order and values as breed_appearance.php.
    'bluetick_coonhound' => [
        ['key' => 'blue-ticked-tan', 'value' => 'dark blue ticked (thickly mottled) with black spots, a black head and tan markings', 'en' => 'Blue ticked with tan', 'sl' => 'Modro pegast z rjavimi oznakami', 'de' => 'Blau getüpfelt mit Loh'],
        ['key' => 'blue-ticked', 'value' => 'dark blue ticked (thickly mottled) with black spots and a black head', 'en' => 'Blue ticked', 'sl' => 'Modro pegast', 'de' => 'Blau getüpfelt'],
    ],
    // M5-R10-142: FCI-Standard N° 126 (S1062) rich red and white only; same value as breed_appearance.php.
    'welsh_springer_spaniel' => [
        ['key' => 'red-white', 'value' => 'rich red and white', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
    ],
    // M5-R10-143: FCI-Standard N° 12 (S1070) "White should predominate, all white, white with tan, black and tan or black
    // markings."; same values as breed_appearance.php.
    'smooth_fox_terrier' => [
        ['key' => 'tricolour', 'value' => 'white with black and tan markings', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'white-tan', 'value' => 'white with tan markings', 'en' => 'White and tan', 'sl' => 'Bel z rjavimi lisami', 'de' => 'Weiß mit Loh'],
        ['key' => 'white-black', 'value' => 'white with black markings', 'en' => 'White and black', 'sl' => 'Bel s črnimi lisami', 'de' => 'Weiß-schwarz'],
        ['key' => 'white', 'value' => 'all white', 'en' => 'All white', 'sl' => 'Ves bel', 'de' => 'Ganz weiß'],
    ],
    // M5-R10-144: FCI-Standard N° 271 (S1076) "Slate grey, reddish-fawn, black, blue, all shades of grey, brown and sandy
    // with or without white markings." (never merle); same values as breed_appearance.php.
    'bearded_collie' => [
        ['key' => 'grey-white', 'value' => 'slate grey with white markings', 'en' => 'Slate grey and white', 'sl' => 'Skrilasto sivo-bel', 'de' => 'Schiefergrau mit Weiß'],
        ['key' => 'black-white', 'value' => 'black with white markings', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'blue-white', 'value' => 'blue with white markings', 'en' => 'Blue and white', 'sl' => 'Modro-bel', 'de' => 'Blau-weiß'],
        ['key' => 'brown-white', 'value' => 'brown with white markings', 'en' => 'Brown and white', 'sl' => 'Rjavo-bel', 'de' => 'Braun-weiß'],
        ['key' => 'fawn-white', 'value' => 'reddish-fawn with white markings', 'en' => 'Reddish fawn and white', 'sl' => 'Rdečkasto plavo-bel', 'de' => 'Rötlich falb mit Weiß'],
        ['key' => 'sandy-white', 'value' => 'sandy with white markings', 'en' => 'Sandy and white', 'sl' => 'Peščeno-bel', 'de' => 'Sandfarben mit Weiß'],
    ],
    'maine_coon' => [
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'silver', 'value' => 'silver', 'en' => 'Silver', 'sl' => 'Srebrn', 'de' => 'Silber'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'blue-grey', 'value' => 'blue-grey', 'en' => 'Blue-grey', 'sl' => 'Modro siv', 'de' => 'Blaugrau'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'tortoiseshell', 'value' => 'tortoiseshell black and red', 'en' => 'Tortoiseshell', 'sl' => 'Želvovinast', 'de' => 'Schildpatt'],
    ],
    'british_shorthair' => [
        ['key' => 'blue-grey', 'value' => 'blue-grey', 'en' => 'Blue-grey', 'sl' => 'Modro siv', 'de' => 'Blaugrau'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'lilac', 'value' => 'lilac', 'en' => 'Lilac', 'sl' => 'Lila', 'de' => 'Lilac'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'silver', 'value' => 'silver', 'en' => 'Silver', 'sl' => 'Srebrn', 'de' => 'Silber'],
        ['key' => 'tortoiseshell', 'value' => 'tortoiseshell black and red', 'en' => 'Tortoiseshell', 'sl' => 'Želvovinast', 'de' => 'Schildpatt'],
    ],
    'ragdoll' => [
        ['key' => 'seal-point', 'value' => 'seal point (a pale cream body with dark seal-brown face mask, ears, legs and tail)', 'en' => 'Seal point', 'sl' => 'Seal point (temne točke)', 'de' => 'Seal Point'],
        ['key' => 'blue-point', 'value' => 'blue point (a pale bluish-white body with grey-blue face mask, ears, legs and tail)', 'en' => 'Blue point', 'sl' => 'Blue point (modre točke)', 'de' => 'Blue Point'],
        ['key' => 'chocolate-point', 'value' => 'chocolate point (an ivory body with milk-chocolate face mask, ears, legs and tail)', 'en' => 'Chocolate point', 'sl' => 'Chocolate point (čokoladne točke)', 'de' => 'Chocolate Point'],
        ['key' => 'lilac-point', 'value' => 'lilac point (a white body with pinkish-grey face mask, ears, legs and tail)', 'en' => 'Lilac point', 'sl' => 'Lilac point (lila točke)', 'de' => 'Lilac Point'],
        ['key' => 'red-point', 'value' => 'red point (a creamy white body with reddish-orange face mask, ears, legs and tail)', 'en' => 'Red point', 'sl' => 'Red point (rdeče točke)', 'de' => 'Red Point'],
        ['key' => 'cream-point', 'value' => 'cream point (a white body with soft cream face mask, ears, legs and tail)', 'en' => 'Cream point', 'sl' => 'Cream point (kremaste točke)', 'de' => 'Cream Point'],
    ],
    'siberian_cat' => [
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'silver', 'value' => 'silver', 'en' => 'Silver', 'sl' => 'Srebrn', 'de' => 'Silber'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'blue-grey', 'value' => 'blue-grey', 'en' => 'Blue-grey', 'sl' => 'Modro siv', 'de' => 'Blaugrau'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'tortoiseshell', 'value' => 'tortoiseshell black and red', 'en' => 'Tortoiseshell', 'sl' => 'Želvovinast', 'de' => 'Schildpatt'],
    ],
    'norwegian_forest_cat' => [
        ['key' => 'brown', 'value' => 'brown', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'silver', 'value' => 'silver', 'en' => 'Silver', 'sl' => 'Srebrn', 'de' => 'Silber'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'black', 'value' => 'black', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'blue-grey', 'value' => 'blue-grey', 'en' => 'Blue-grey', 'sl' => 'Modro siv', 'de' => 'Blaugrau'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'tortoiseshell', 'value' => 'tortoiseshell black and red', 'en' => 'Tortoiseshell', 'sl' => 'Želvovinast', 'de' => 'Schildpatt'],
    ],
    'bengal' => [
        ['key' => 'brown-spotted', 'value' => 'golden-brown with black markings', 'en' => 'Brown spotted', 'sl' => 'Rjavo lisast', 'de' => 'Braun getupft'],
        ['key' => 'silver-spotted', 'value' => 'silver with black markings', 'en' => 'Silver spotted', 'sl' => 'Srebrno lisast', 'de' => 'Silber getupft'],
        ['key' => 'snow', 'value' => 'pale ivory snow with seal-brown markings', 'en' => 'Snow', 'sl' => 'Snežni', 'de' => 'Schneeweiß'],
    ],
    // M5-R10-145: AKC standard (S1091) colour list (FCI S1085 "Any colour or combination of colours is permissible. Brindles
    // are undesirable.") — same values as breed_appearance.php.
    'saluki' => [
        ['key' => 'fawn', 'value' => 'fawn', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'cream', 'value' => 'cream', 'en' => 'Cream', 'sl' => 'Kremast', 'de' => 'Creme'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
        ['key' => 'golden', 'value' => 'golden', 'en' => 'Golden', 'sl' => 'Zlat', 'de' => 'Golden'],
        ['key' => 'red', 'value' => 'red', 'en' => 'Red', 'sl' => 'Rdeč', 'de' => 'Rot'],
        ['key' => 'grizzle-tan', 'value' => 'grizzle and tan', 'en' => 'Grizzle and tan', 'sl' => 'Sivkast z rjavimi oznakami', 'de' => 'Grizzle mit Loh'],
        ['key' => 'tricolour', 'value' => 'tricolour (white, black and tan)', 'en' => 'Tricolour', 'sl' => 'Tribarven', 'de' => 'Tricolor'],
        ['key' => 'black-tan', 'value' => 'black and tan', 'en' => 'Black and tan', 'sl' => 'Črn z rjavimi oznakami', 'de' => 'Schwarz mit Loh'],
    ],
    // M5-R10-146: FCI-Standard N° 105 S1094 "Solid black, grey, brown, fawn, pale fawn, white or more or less pied."
    // (AKC S1097: all may include white markings) — same order as the appearance block; black = the portrait default.
    'barbet' => [
        ['key' => 'black', 'value' => 'solid black with a black nose', 'en' => 'Black', 'sl' => 'Črn', 'de' => 'Schwarz'],
        ['key' => 'brown', 'value' => 'solid brown with a brown nose', 'en' => 'Brown', 'sl' => 'Rjav', 'de' => 'Braun'],
        ['key' => 'grey', 'value' => 'solid grey', 'en' => 'Grey', 'sl' => 'Siv', 'de' => 'Grau'],
        ['key' => 'fawn', 'value' => 'fawn (red-fawn)', 'en' => 'Fawn', 'sl' => 'Plavo rjav', 'de' => 'Falb'],
        ['key' => 'black-white', 'value' => 'black with white markings (pied)', 'en' => 'Black and white', 'sl' => 'Črno-bel', 'de' => 'Schwarz-weiß'],
        ['key' => 'brown-white', 'value' => 'brown with white markings (pied)', 'en' => 'Brown and white', 'sl' => 'Rjavo-bel', 'de' => 'Braun-weiß'],
        ['key' => 'pale-fawn', 'value' => 'pale fawn', 'en' => 'Pale fawn', 'sl' => 'Svetlo plavo rjav', 'de' => 'Blassfalb'],
        ['key' => 'white', 'value' => 'white', 'en' => 'White', 'sl' => 'Bel', 'de' => 'Weiß'],
    ],
    // M5-R10-147: FCI-Standard N° 289 S1100 "White markings always accompany the main colour." (fawn / red from cream to
    // reddish brown, grey shaded, chocolate brown, black, pied) — same order as the appearance block; red and white = the
    // portrait default.
    'icelandic_sheepdog' => [
        ['key' => 'red-white', 'value' => 'red with white markings', 'en' => 'Red and white', 'sl' => 'Rdeče-bel', 'de' => 'Rot-weiß'],
        ['key' => 'black-tan-white', 'value' => 'black and tan with white markings', 'en' => 'Tricolour (black, tan, white)', 'sl' => 'Trobarven (črn, rjavkast, bel)', 'de' => 'Tricolor (schwarz, loh, weiß)'],
        ['key' => 'cream-white', 'value' => 'cream with white markings', 'en' => 'Cream and white', 'sl' => 'Kremasto-bel', 'de' => 'Creme mit Weiß'],
        ['key' => 'sable-white', 'value' => 'red sable with white markings', 'en' => 'Red sable and white', 'sl' => 'Rdeče sobolji z belo', 'de' => 'Rotzobel mit Weiß'],
        ['key' => 'grey-white', 'value' => 'grey with white markings', 'en' => 'Grey and white', 'sl' => 'Sivo-bel', 'de' => 'Grau-weiß'],
        ['key' => 'chocolate-tan-white', 'value' => 'chocolate and tan with white markings', 'en' => 'Chocolate, tan and white', 'sl' => 'Čokoladno-rjavkasto-bel', 'de' => 'Schokobraun, loh und weiß'],
        ['key' => 'white-red', 'value' => 'white with red patches (pied)', 'en' => 'White with red patches', 'sl' => 'Bel z rdečimi lisami', 'de' => 'Weiß mit roten Platten'],
    ],
];
