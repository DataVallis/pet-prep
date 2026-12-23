<?php

/*
|--------------------------------------------------------------------------
| M6-N01: what a real dog costs (parent cost counter)
|--------------------------------------------------------------------------
| PDSA »The cost of owning a dog« (United Kingdom) — MINIMUM amounts by size of dog, the same
| figures as the website page »How much work is a dog?« (pet-prep-website
| src/lib/realCostProfile.ts, tools/real-cost/src/rates.js). GBP is converted to EUR at one fixed
| ECB rate and always shown with »~«; GBP is never a display currency (David 2026-11-17).
| PDSA has no figure for giant dogs: they use the large figure as a floor. The mutt (no breed)
| counts as medium. No figure for cats yet → no counter for a cat.
|
| `sizes` = the breed registry's `facets.size` (toy → small, small_medium → medium, medium_large →
| large). A new dog breed is added here; PetCostTest fails when one is missing.
*/

return [
    'source' => 'PDSA',
    'source_url' => 'https://www.pdsa.org.uk/pet-help-and-advice/looking-after-your-pet/puppies-dogs/the-cost-of-owning-a-dog',

    // ECB euro reference rate, 13 November 2026: 1 EUR = 0.83559 GBP.
    'gbp_per_eur' => 0.83559,

    // GBP.
    'amounts' => [
        'small' => ['setup' => 415, 'monthly' => 69],
        'medium' => ['setup' => 531, 'monthly' => 83],
        'large' => ['setup' => 560, 'monthly' => 116],
        'giant' => ['setup' => 560, 'monthly' => 116],
    ],

    'sizes' => [
        'small' => [
            'french_bulldog', 'cavalier_king_charles_spaniel', 'beagle', 'havanese', 'west_highland_white_terrier',
            'yorkshire_terrier', 'pembroke_welsh_corgi', 'miniature_schnauzer', 'shih_tzu', 'pomeranian',
            'boston_terrier', 'miniature_american_shepherd', 'chihuahua', 'shetland_sheepdog', 'american_cocker_spaniel',
            'english_cocker_spaniel', 'maltese', 'pug', 'papillon', 'bichon_frise',
            'italian_greyhound', 'cardigan_welsh_corgi', 'staffordshire_bull_terrier', 'russell_terrier', 'chinese_crested',
            'cairn_terrier', 'miniature_pinscher', 'rat_terrier', 'brussels_griffon', 'pekingese',
            'coton_de_tulear', 'lhasa_apso', 'border_terrier', 'japanese_chin', 'norwich_terrier',
            'miniature_bull_terrier', 'schipperke', 'toy_fox_terrier', 'australian_silky_terrier', 'parson_russell_terrier',
            'wire_fox_terrier', 'welsh_terrier', 'american_hairless_terrier', 'tibetan_spaniel', 'norfolk_terrier',
            'bedlington_terrier', 'irish_terrier', 'smooth_fox_terrier',
        ],
        'medium' => [
            'mutt', 'border_collie', 'standard_poodle', 'dachshund', 'australian_shepherd',
            'bulldog', 'english_springer_spaniel', 'brittany', 'shiba_inu', 'portuguese_water_dog',
            'australian_cattle_dog', 'whippet', 'samoyed', 'scottish_terrier', 'nova_scotia_duck_tolling_retriever',
            'bull_terrier', 'soft_coated_wheaten_terrier', 'american_staffordshire_terrier', 'lagotto_romagnolo', 'basenji',
            'shar_pei', 'keeshond', 'standard_schnauzer', 'manchester_terrier', 'tibetan_terrier',
            'xoloitzcuintli', 'mudi', 'norwegian_elkhound', 'finnish_lapphund', 'german_pinscher',
            'kerry_blue_terrier', 'bluetick_coonhound', 'welsh_springer_spaniel', 'bearded_collie', 'barbet',
            'icelandic_sheepdog',
        ],
        'large' => [
            'labrador_retriever', 'golden_retriever', 'german_shepherd', 'bernese_mountain_dog', 'siberian_husky',
            'rottweiler', 'german_shorthaired_pointer', 'cane_corso', 'dobermann', 'boxer',
            'belgian_malinois', 'basset_hound', 'hungarian_vizsla', 'rough_collie', 'mastiff',
            'rhodesian_ridgeback', 'newfoundland', 'dalmatian', 'wirehaired_pointing_griffon', 'chesapeake_bay_retriever',
            'weimaraner', 'giant_schnauzer', 'bloodhound', 'akita', 'german_wirehaired_pointer',
            'airedale_terrier', 'bullmastiff', 'pyrenean_mountain_dog', 'alaskan_malamute', 'greater_swiss_mountain_dog',
            'irish_setter', 'anatolian_shepherd_dog', 'chow_chow', 'old_english_sheepdog', 'english_setter',
            'dogue_de_bordeaux', 'flat_coated_retriever', 'leonberger', 'beauceron', 'bouvier_des_flandres',
            'borzoi', 'belgian_tervuren', 'gordon_setter', 'afghan_hound', 'greyhound',
            'spinone_italiano', 'pointer', 'black_russian_terrier', 'neapolitan_mastiff', 'belgian_sheepdog',
            'bracco_italiano', 'saluki',
        ],
        'giant' => [
            'great_dane', 'saint_bernard', 'irish_wolfhound',
        ],
    ],
];
