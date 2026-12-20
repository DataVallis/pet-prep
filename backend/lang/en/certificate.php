<?php

/*
 * Responsibility Certificate PDF — English (M2-01d, CERTIFICATE_SPEC §2; the
 * approved design, claude.ai artifact "PetPrep certifikat"). Same keys as
 * lang/sl/certificate.php. `sentence` is a dog's (walks), `sentence_cat` a cat's
 * (play and the litter box — a cat never walks, CAT_SPEC Q1).
 */

return [
    'document_title' => 'Certificate of Responsibility',
    'eyebrow' => '12-WEEK PETPREP CHALLENGE',
    'title' => 'Certificate of Responsibility',
    'awarded_to' => 'Awarded to',
    'sentence' => 'for 12 weeks of faithful care for their pet. Feeding, walks, cleaning up and vet visits — every day, even when it was hard.',
    'sentence_cat' => 'for 12 weeks of faithful care for their pet. Feeding, play, cleaning the litter box and vet visits — every day, even when it was hard.',
    'care_score' => 'CARE SCORE',
    'out_of' => 'out of 100',
    'pet' => 'PET',
    'duration' => 'DURATION',
    'weeks' => '12 weeks',
    'days_of_care' => '84 days of care',
    'date' => 'Date',
    'parent_signature' => 'Parent’s signature',
    'verified' => 'VERIFIED',
    'slogan' => 'Ready for a pet. There for its whole life.',
    'number' => 'No.',
    'site' => 'petprep.si',
    'filename' => 'PetPrep-Certificate-:number.pdf',
    // Chapter 2 »Teen« (CHAPTERS_SPEC §3.5) — only these keys differ from chapter 1.
    'chapter2' => [
        'document_title' => 'Certificate — PetPrep chapter 2: Teen',
        'eyebrow' => 'PETPREP CHAPTER 2 · TEEN',
        'title' => 'Certificate — Teen',
        'sentence' => 'for 8 weeks of patient, consistent care for their teenage dog. Daily care, training on stubborn days and new commands — calm and steady, even when it was hard.',
        'weeks' => '8 weeks',
        'days_of_care' => '56 days of care',
    ],
    // Chapter 3 »Old age« (CHAPTERS_SPEC §4.5, M6-C07) — only these keys differ from chapter 1.
    'chapter3' => [
        'document_title' => 'Certificate — PetPrep chapter 3: Caring for an older pet',
        'eyebrow' => 'PETPREP CHAPTER 3 · OLD AGE',
        'title' => 'Certificate — Caring for an older pet',
        'sentence' => 'for 6 weeks of gentle care for their older dog. Shorter walks, a softer bed, more patience and attention — care that adapts when a pet needs more.',
        'weeks' => '6 weeks',
        'days_of_care' => '42 days of care',
    ],
];
