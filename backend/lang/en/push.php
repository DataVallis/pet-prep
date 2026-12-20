<?php

/*
 * Push texts — English (M1-18; reference language, same keys as lang/sl).
 * Bodies never contain any name; the child's name never appears in any push
 * (Expo / APNs / FCM are third parties, lock screens are public). `title` is
 * the fallback — the push title is the pet's name when the parent set one
 * (PushCopy::title(), David 2026-10-17). Rendered per device in `device_push_tokens.locale`
 * (App\Services\Push\PushCopy).
 */

return [
    'title' => 'PetPrep',

    'soft' => [
        'hunger' => 'Your dog is giving you a gentle look and pointing at the food bowl.',
        'thirst' => 'Your dog is giving you a gentle look and pointing at the empty water bowl.',
        'hygiene' => 'Your dog is giving you a gentle look and pointing at a mess that needs cleaning up.',
    ],

    'critical' => [
        'hunger' => 'Your dog is very hungry. Feed it as soon as you can.',
        'thirst' => 'Your dog is very thirsty. Give it water as soon as you can.',
        'hygiene' => 'Your dog made a mess! Clean it up as soon as you can, or it will get sick.',
    ],

    // M3-12 (David 2026-10-07): a reminder never asks for an action the app refuses
    // right now — instead of "feed now" it says when it will be possible, or "clean first".
    'wait' => [
        'hunger' => 'Your dog is getting hungry. The next meal is at :time — don’t forget it.',
        'thirst' => 'Your dog is thirsty. You can give it water again at :time — don’t forget it.',
    ],

    'clean_first' => [
        'hunger' => 'Your dog is hungry, but the mess has to be cleaned up first. Then you can feed it.',
        'thirst' => 'Your dog is thirsty, but the mess has to be cleaned up first. Then you can give it water.',
    ],

    // M5-R06-06b (David 2026-10-09): food / water are refused while a chewed item is open, but
    // cleaning does not resolve it — it is tidied up with a toy ("tidy first").
    'tidy_first' => [
        'hunger' => 'Your dog is hungry, but first tidy up what it chewed and give it a toy. Then you can feed it.',
        'thirst' => 'Your dog is thirsty, but first tidy up what it chewed and give it a toy. Then you can give it water.',
    ],

    'clean_and_tidy_first' => [
        'hunger' => 'Your dog is hungry, but first clean up the mess, tidy up what it chewed and give it a toy. Then you can feed it.',
        'thirst' => 'Your dog is thirsty, but first clean up the mess, tidy up what it chewed and give it a toy. Then you can give it water.',
    ],

    // M5-R06-06b (David 2026-10-09, M3-12): the same first step, but the meal / water stays
    // refused until later today even once the mess is gone — the time, not "then you can feed it".
    'clean_first_wait' => [
        'hunger' => 'Your dog is hungry, but the mess has to be cleaned up first. The next meal is at :time.',
        'thirst' => 'Your dog is thirsty, but the mess has to be cleaned up first. You can give it water again at :time.',
    ],

    'tidy_first_wait' => [
        'hunger' => 'Your dog is hungry, but first tidy up what it chewed and give it a toy. The next meal is at :time.',
        'thirst' => 'Your dog is thirsty, but first tidy up what it chewed and give it a toy. You can give it water again at :time.',
    ],

    'clean_and_tidy_first_wait' => [
        'hunger' => 'Your dog is hungry, but first clean up the mess, tidy up what it chewed and give it a toy. The next meal is at :time.',
        'thirst' => 'Your dog is thirsty, but first clean up the mess, tidy up what it chewed and give it a toy. You can give it water again at :time.',
    ],

    // M3-12: a chewed item is not scrubbed away — it is tidied up and swapped for a toy.
    'tidy' => [
        'soft' => 'Your dog has chewed something. Tidy it up and give it a toy.',
        'critical' => 'Your dog chewed a slipper! Tidy it up and give it a toy as soon as you can, or it will get sick.',
    ],

    'clean_and_tidy' => [
        'soft' => 'Your dog is waiting: clean up the mess, tidy away what it chewed and give it a toy.',
        'critical' => 'Clean up the mess, tidy away what it chewed and give your dog a toy as soon as you can, or it will get sick.',
    ],

    // M5-T12 (QA, privacy): one neutral body for every child — it names no unit (steps / wheelchair
    // pushes), because push texts pass Expo / APNs / FCM and show on the lock screen.
    'walk_reminder' => 'Your pup is longing for a proper walk. Shall we go?',
    'medicine_due' => 'Time for the medicine from the vet. Open the app and give it now.',

    // M5-R02 (David 2026-11-08): the night's quiet hours ended, the puppy must go out soon.
    // Children only, no names; no minute count (the deadline is counted outside quiet hours).
    'take_out_reminder' => 'Good morning! After the night your pup needs to go out soon. Press “Take out”.',

    // David 2026-11-26: start of the evening window (2 h before the night's quiet hours) — the
    // puppy must go out once more before bed. Children only, no names, once a day.
    'take_out_reminder_evening' => 'Your pup needs to go out once more before bed. Press “Take out”.',
    // David 2026-11-27: the same, sent inside the window, with the bedtime (pet clock, 12 / 24 h per phone).
    'take_out_reminder_evening_at' => 'Your pup needs to go out once more before bed — by :time at the latest. Press “Take out”.',

    'parent_alarm' => 'Your child hasn’t looked after the dog today.',

    'parent_alarm_detail' => [
        'hunger' => 'The dog has had no food for over an hour.',
        'thirst' => 'The dog has had no water for over an hour.',
        'hygiene' => 'A mess has not been cleaned up for over an hour.',
    ],

    'illness' => [
        'child' => [
            'hygiene' => 'Your dog lived in a mess for too long and got sick. It will stay at the vet for 12 hours of observation.',
            'walk' => 'Your dog didn’t go for a walk yesterday and got sick. It will stay at the vet for 12 hours of observation.',
            'other' => 'Your dog got sick. It will stay at the vet for 12 hours of observation.',
        ],
        'parent' => [
            'hygiene' => 'The dog got sick because a mess wasn’t cleaned up. It will stay at the vet for 12 hours of observation.',
            'walk' => 'The dog got sick because it didn’t go for a walk yesterday. It will stay at the vet for 12 hours of observation.',
            'other' => 'The dog got sick. It will stay at the vet for 12 hours of observation.',
        ],
    ],

    'game_over' => [
        'child' => 'Your dog has gone to a shelter because nobody looked after it for too long. Talk to your parents.',
        'parent' => 'The dog has gone to a shelter because it went 24 hours without essential care. Choose how to continue in the app.',
    ],

    // M3-11 (PAYMENTS_SPEC): trial day 6 (parents only) and the payment lock.
    // M6-T01 (TRIAL_SPEC T9): the day before the 7-day trial ends (parents only).
    'trial_ending' => 'The free week with the dog ends tomorrow. See how it went and continue the 12-week challenge in the app.',

    // M6-T01: 7 and 30 days after the trial ended (parents only, then nothing more).
    'trial_follow_up' => 'The dog is sleeping peacefully and waiting. You can continue the 12-week challenge in the app any time.',

    'payment_required' => [
        'child' => 'The game is waiting for your parent. Your dog is safe and resting.',
        'parent' => 'The free trial has ended. The dog is waiting safely until you unlock the 12-week challenge in the app.',
        'parent_no_trial' => 'The dog is waiting safely until you unlock the 12-week challenge in the app.',
        // M6-T01: the end of the 7-day trial (no prices or buy prompts for the child).
        'parent_trial_ended' => 'The free week is over. The report is waiting in the app, and the dog sleeps peacefully until you continue the challenge.',
        'child_trial_ended' => 'Your dog is asleep and waiting for you.',
    ],

    /*
     * M5-R06-06 (plan T8, CAT_SPEC §6 / §9): cat texts. PushCopy picks `cat.<key>` for a cat
     * and falls back to the dog key only for dog-only keys (walk, chewing — a cat never gets
     * them). Keys that exist only here (play / litter reminders, scratcher variants) are the
     * cat's own. Claude's draft, awaiting David's read-through before the cat switch-on
     * (R06-09) — docs/product/CAT_TEXTS_REVIEW.md. One noun for every life stage, like the dog.
     */
    'cat' => [
        'soft' => [
            'hunger' => 'Your cat is giving you a gentle look and sitting by the empty food bowl.',
            'thirst' => 'Your cat is giving you a gentle look and sitting by the empty water bowl.',
            'hygiene' => 'Your cat is giving you a gentle look — there’s a mess next to the litter tray that needs cleaning up.',
        ],

        'critical' => [
            'hunger' => 'Your cat is very hungry. Feed it as soon as you can.',
            'thirst' => 'Your cat is very thirsty. Give it water as soon as you can.',
            'hygiene' => 'Your cat made a mess next to the litter tray! Clean it up as soon as you can, or it will get sick.',
        ],

        // M3-12: when the next meal / water is later today.
        'wait' => [
            'hunger' => 'Your cat is getting hungry. The next meal is at :time — don’t forget it.',
            'thirst' => 'Your cat is thirsty. You can give it water again at :time — don’t forget it.',
        ],

        // M3-12: food / water are refused while a mess next to the tray is open.
        'clean_first' => [
            'hunger' => 'Your cat is hungry, but the mess has to be cleaned up first. Then you can feed it.',
            'thirst' => 'Your cat is thirsty, but the mess has to be cleaned up first. Then you can give it water.',
        ],

        // M3-12 (QA m3, R06-05): only a scratching is open — cleaning does not resolve it, the scratcher does.
        'scratcher_first' => [
            'hunger' => 'Your cat is hungry, but first carry it to the scratching post and praise it. Then you can feed it.',
            'thirst' => 'Your cat is thirsty, but first carry it to the scratching post and praise it. Then you can give it water.',
        ],

        // M3-12: a scratching plus a mess next to the tray.
        'clean_and_scratcher_first' => [
            'hunger' => 'Your cat is hungry, but first clean up the mess, then carry it to the scratching post and praise it. Then you can feed it.',
            'thirst' => 'Your cat is thirsty, but first clean up the mess, then carry it to the scratching post and praise it. Then you can give it water.',
        ],

        // M3-12 (QA R06-06 m1): the same first steps, but the meal / water is refused until later
        // today even once the mess is gone — no "then you can feed it", the time instead.
        'clean_first_wait' => [
            'hunger' => 'Your cat is hungry, but the mess has to be cleaned up first. The next meal is at :time.',
            'thirst' => 'Your cat is thirsty, but the mess has to be cleaned up first. You can give it water again at :time.',
        ],

        'scratcher_first_wait' => [
            'hunger' => 'Your cat is hungry, but first carry it to the scratching post and praise it. The next meal is at :time.',
            'thirst' => 'Your cat is thirsty, but first carry it to the scratching post and praise it. You can give it water again at :time.',
        ],

        'clean_and_scratcher_first_wait' => [
            'hunger' => 'Your cat is hungry, but first clean up the mess, then carry it to the scratching post and praise it. The next meal is at :time.',
            'thirst' => 'Your cat is thirsty, but first clean up the mess, then carry it to the scratching post and praise it. You can give it water again at :time.',
        ],

        // M5-R06-05: the cat scratched the sofa — resolved by carrying it to the scratcher and praising it, not by cleaning.
        'scratcher' => [
            'soft' => 'Your cat has scratched the sofa. Carry it to the scratching post and praise it.',
            'critical' => 'Your cat scratched the sofa! Carry it to the scratching post and praise it as soon as you can, or it will get sick.',
        ],

        'clean_and_scratcher' => [
            'soft' => 'Your cat is waiting: clean up the mess, then carry it to the scratching post and praise it.',
            'critical' => 'Clean up the mess, carry your cat to the scratching post and praise it as soon as you can, or it will get sick.',
        ],

        // M5-R06-04: the daily play reminder (instead of the walk).
        'play_reminder' => 'Your cat hasn’t played today and is waiting for the feather wand. Shall we play?',

        // M5-R06-05: an open litter use is due within the hour.
        'litter_reminder' => 'Your cat has used the litter tray. Scoop the tray soon, before it starts to smell.',

        'parent_alarm' => 'Your child hasn’t looked after the cat today.',

        'parent_alarm_detail' => [
            'hunger' => 'The cat has had no food for over an hour.',
            'thirst' => 'The cat has had no water for over an hour.',
            'hygiene' => 'A mess has not been taken care of for over an hour.',
        ],

        // A cat never gets sick from a missed walk (CAT_SPEC Q2) — no `walk` reason.
        'illness' => [
            'child' => [
                'hygiene' => 'Your cat lived in a mess for too long and got sick. It will stay at the vet for 12 hours of observation.',
                'other' => 'Your cat got sick. It will stay at the vet for 12 hours of observation.',
            ],
            'parent' => [
                'hygiene' => 'The cat got sick because a mess wasn’t taken care of. It will stay at the vet for 12 hours of observation.',
                'other' => 'The cat got sick. It will stay at the vet for 12 hours of observation.',
            ],
        ],

        'game_over' => [
            'child' => 'Your cat has gone to a shelter because nobody looked after it for too long. Talk to your parents.',
            'parent' => 'The cat has gone to a shelter because it went 24 hours without essential care. Choose how to continue in the app.',
        ],

        // M5-T13: the first birthday (title = name, body without it).
        'pet_birthday' => [
            'child' => 'Happy birthday! Your kitty is 1 year old today. Come and celebrate!',
            'parent' => 'The kitty turns 1 today. See the celebration in the app.',
        ],

        'payment_required' => [
            'child' => 'The game is waiting for your parent. Your cat is safe and resting.',
            'parent' => 'The free trial has ended. The cat is waiting safely until you unlock the 12-week challenge in the app.',
            'parent_no_trial' => 'The cat is waiting safely until you unlock the 12-week challenge in the app.',
            'parent_trial_ended' => 'The free week is over. The report is waiting in the app, and the cat sleeps peacefully until you continue the challenge.',
            'child_trial_ended' => 'Your cat is asleep and waiting for you.',
        ],

        'trial_ending' => 'The free week with the cat ends tomorrow. See how it went and continue the 12-week challenge in the app.',
        'trial_follow_up' => 'The cat is sleeping peacefully and waiting. You can continue the 12-week challenge in the app any time.',

        // M6-U02: the day-7 upgrade reminder (parents only, no names in the body).
        'upgrade_reminder' => 'Your child has been looking after the cat for 7 days. Time for the real test? In the app you can start the 12-week challenge with the same cat.',
    ],

    // M6-U02 (FREE_PET_UPGRADE_SPEC U5 / D1, David 2026-11-10): a free pet's first 7 days went well.
    // Parents only; title = the pet's name (when set), the body never names the pet or the child. No price.
    'upgrade_reminder' => 'Your child has been looking after the dog for 7 days. Time for the real test? In the app you can start the 12-week challenge with the same dog.',

    // M6-C03 (CHAPTERS_SPEC §2a): a child sent the wish for the next chapter. Parents only;
    // the title is the pet's name (when set), the body never names the child or a price.
    'chapter_wish' => 'Your child would like the next chapter, “Teenager”. You can read about it in the app.',
    'chapter_wish_3' => 'Your child would like the next chapter, “Old age”. You can read about it in the app.',

    // School milestone (David 2026-11-28): the dog learned a command for the first time. Parents only;
    // title = the pet's name (when set), the body never names the child. Command names = the app (training.json).
    'command_learned' => [
        'body' => 'Your pup learned a new command: “:command”!',
        // A stored row with an unknown command.
        'other' => 'Your pup learned a new command!',
        'commands' => [
            'sit' => 'Sit',
            'come' => 'Come',
            'place' => 'Place',
            'potty' => 'Potty outside',
            'heel' => 'Heel',
            'leave' => 'Leave it',
            'wait' => 'Wait',
        ],
    ],

    // M5-R18 / R20 follow-up (David 2026-10-24): a new period of the parent's care reminder.
    // Parents only; title = the pet's name (when set), the body never names it.
    'care_reminder' => [
        'groomer_visit' => "It's time for a visit to the dog groomer. Confirm it in the app once it's done.",
        'bath' => "It's time for a bath. Confirm it in the app once it's done.",
    ],

    // M5-T13 (APP_REFINEMENT_SPEC §9, David 2026-10-20): the pet turned 1 by the simulation's
    // age formula. Title = the pet's name (when set); the body never names it.
    'pet_birthday' => [
        'child' => 'Happy birthday! Your pup is 1 year old today. Come and celebrate!',
        'parent' => 'The pup turns 1 today. See the celebration in the app.',
    ],

    // M5-T06 (APP_REFINEMENT_SPEC §13, David 2026-10-20): the preparation ended. The title is the
    // pet's name (when set), the body never names it; gender-neutral (David 2026-10-21); never says how the pet was prepared.
    'pet_ready' => [
        'child' => 'Everything is ready. Come and say hello!',
        'parent' => 'Everything is ready. The pet is waiting in the app.',
    ],

    // M2-01d (CERTIFICATE_SPEC, David 2026-10-12): a child's challenge ended — parents only,
    // species-neutral (no cat text needed), no names.
    'challenge_completed' => [
        'certificate' => 'Your child’s 12-week PetPrep challenge is complete! Open the app to create the Certificate of Responsibility.',
        'report' => 'Your child’s 12-week PetPrep challenge has ended. The challenge report is waiting for you in the app.',
    ],

    // M6-W01 »Wishes« (WISHES_API §6, David 2026-10-27): a child wished for an item. Parents only;
    // title = the pet's name (when set), the body never names anyone.
    'wish_created' => [
        'body' => 'Your child is wishing for :item.',
    ],
    'wish_items' => [
        'dog_bed' => 'a bed',
        'cat_basket' => 'a basket',
        'dog_bowls' => 'bowls',
        'cat_bowls' => 'bowls',
        'dog_rope' => 'a rope toy',
        'dog_squeaky' => 'a squeaky toy',
        'cat_mouse' => 'a plush mouse',
        'cat_feather' => 'a feather wand',
        'dog_treats' => 'treats',
        'cat_treats' => 'treats',
        'other' => 'something new',
    ],
    // M6-W03 (SHOP_SPEC §3 step 4, David 2026-11-03): the bought item's content is there. Caretaker
    // children only (informal); title = the pet's name (when set), the body never names anyone.
    'item_ready' => [
        'dog_bed' => 'The new bed is here. Come and see!',
        'cat_basket' => 'The new basket is here. Come and see!',
        'dog_bowls' => 'The new bowls are here. Come and see!',
        'cat_bowls' => 'The new bowls are here. Come and see!',
        'dog_rope' => 'The new rope toy is here. Come and see!',
        'dog_squeaky' => 'The new squeaky toy is here. Come and see!',
        'cat_mouse' => 'The new plush mouse is here. Come and see!',
        'cat_feather' => 'The new feather wand is here. Come and see!',
        'dog_treats' => 'The treats are here. Come and see!',
        'cat_treats' => 'The treats are here. Come and see!',
        'other' => 'Something new is here. Come and see!',
    ],

    // M6-P04 »Moj pravi ljubljenček« (PHASE2_SPEC §6 P9): the parents' reminders for the family's
    // REAL pet. Parents only; title = the real pet's name; the body never names a child.
    'real_pet' => [
        'health_one' => 'Due today: :what.',
        'health_many' => ':count health reminders are due today. Mark them in the app once they are done.',
        'streak' => ':days days in a row: some of today\'s tasks are still open. Tick them in the app once they are done.',
        'kinds' => [
            'vaccination' => 'vaccination',
            'parasites' => 'parasite protection',
            'vet_check' => 'vet check-up',
            'medication' => 'medication',
            'grooming' => 'grooming',
            'other' => 'a health reminder',
        ],
    ],
];
