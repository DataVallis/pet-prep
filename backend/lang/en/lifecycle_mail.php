<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Trial ends',
    'days_label' => 'Days your child cared for the pet',
    'opt_out' => 'Don\'t send me any more reminders',
    'trial_ending' => [
        'subject' => 'the free week is ending soon',
        'first' => 'Your child\'s free week with the pet is almost over. A good moment to sit down together and look at how it went.',
        'second' => 'When the week ends, the pet falls asleep and nothing bad can happen to it. The report on the first week is waiting for you in the PetPrep app.',
    ],
    'trial_ended' => [
        'subject' => 'the free week is over',
        'first' => 'The free week is over. The pet is asleep and safe, and it needs no care while it sleeps.',
        'second' => 'The report on the week is waiting in the PetPrep app. Go through it with your child: what was easy, what was hard, and who remembered the pet in the morning. You decide there whether to continue.',
    ],
    'child_inactive' => [
        'subject' => 'nobody has cared for the pet for 24 hours',
        'first' => 'No child has cared for the pet for 24 hours.',
        'second' => 'If this goes on, the pet will soon go to the virtual shelter and the challenge will end. Remind your child to open the app. If you are away or your child is ill, pause the pet in the parent part of the app.',
    ],
    'certificate' => [
        'subject' => 'the challenge is complete, the certificate is ready',
        'first' => 'The challenge is complete and your child has earned the Responsibility Certificate. Congratulations to you both!',
        'second' => 'Open the PetPrep app, enter the names, and save or print the certificate. The report with the care score is there too.',
    ],
    'report' => [
        'subject' => 'the challenge is complete, the report is ready',
        'first' => 'The challenge is complete. It was not quite enough for the certificate this time, but the report shows clearly what went well and what did not.',
        'second' => 'Open the report in the PetPrep app and go through it with your child. It is a good basis for talking about a real pet.',
    ],
    'game_over' => [
        'subject' => 'the pet has gone to the virtual shelter',
        'first' => 'The pet has gone to the virtual shelter because it went too long without essential care. The challenge has ended.',
        'second' => 'No real animal was harmed, and finding this out now is exactly what PetPrep is for. The report is waiting in the app; talk to your child calmly about what happened.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'E-mail reminders',
        'text' => 'We send you short e-mails about your child\'s pet: when the free week ends, when nobody cares for the pet and when the challenge is complete.',
        'turn_off' => 'Stop the reminders',
        'off_title' => 'Reminders are off',
        'off_text' => 'We will not send you these e-mails any more. You will still get codes for signing in to your account.',
        'turn_on' => 'Turn them back on',
    ],
];
