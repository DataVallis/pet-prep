<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Hi :name,',
    'verify_subject' => 'Confirm your e-mail address',
    'verify_preheader' => 'Your PetPrep confirmation code',
    'verify_intro' => 'Enter this code in the PetPrep app to confirm your e-mail address:',
    'reset_subject' => 'Reset your PetPrep password',
    'reset_preheader' => 'Your code for a new password',
    'reset_intro' => 'We received a request to reset the password of your PetPrep account. Enter this code in the app to choose a new password:',
    'code_label' => 'Your code',
    'valid_minutes' => 'The code is valid for :minutes minutes.',
    'valid_hours' => 'The code is valid for :hours hours.',
    'verify_ignore' => 'If you didn\'t create a PetPrep account, you can ignore this e-mail.',
    'reset_ignore' => 'If you didn\'t ask for a new password, ignore this e-mail. Your password stays the same.',
    'never_share' => 'PetPrep will never ask you for this code. Don\'t share it with anyone.',
    'signoff' => 'Your PetPrep team',
    'footer' => 'You are receiving this e-mail because this address belongs to a PetPrep parent account.',
];
