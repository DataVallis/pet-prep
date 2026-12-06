<?php

// M2-10b: e-mail verification + forgotten password e-mails (AuthEmailComposer). Keys equal in all 15 locales.
// valid_minutes / valid_hours are written for the configured 30 min / 24 h (plural forms).

return [
    'from_name' => 'PetPrep',
    'hello' => 'Dzień dobry, :name,',
    'verify_subject' => 'Potwierdź swój adres e-mail',
    'verify_preheader' => 'Twój kod potwierdzający PetPrep',
    'verify_intro' => 'Wpisz ten kod w aplikacji PetPrep, aby potwierdzić swój adres e-mail:',
    'reset_subject' => 'Zresetuj hasło do PetPrep',
    'reset_preheader' => 'Twój kod do nowego hasła',
    'reset_intro' => 'Otrzymaliśmy prośbę o zresetowanie hasła do Twojego konta PetPrep. Wpisz ten kod w aplikacji i wybierz nowe hasło:',
    'code_label' => 'Twój kod',
    'valid_minutes' => 'Kod jest ważny przez :minutes minut.',
    'valid_hours' => 'Kod jest ważny przez :hours godziny.',
    'verify_ignore' => 'Jeśli nie zakładałeś(-aś) konta PetPrep, zignoruj tę wiadomość.',
    'reset_ignore' => 'Jeśli nie prosiłeś(-aś) o nowe hasło, zignoruj tę wiadomość. Twoje hasło pozostaje bez zmian.',
    'never_share' => 'PetPrep nigdy nie poprosi Cię o ten kod. Nie udostępniaj go nikomu.',
    'signoff' => 'Zespół PetPrep',
    'footer' => 'Otrzymujesz tę wiadomość, ponieważ ten adres należy do konta rodzica w PetPrep.',
];
