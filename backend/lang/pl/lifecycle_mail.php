<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Koniec tygodnia próbnego',
    'days_label' => 'Dni, w których dziecko opiekowało się zwierzakiem',
    'opt_out' => 'Nie wysyłajcie mi więcej przypomnień',
    'trial_ending' => [
        'subject' => 'darmowy tydzień wkrótce się skończy',
        'first' => 'Darmowy tydzień dziecka ze zwierzakiem dobiega końca. To dobry moment, żeby wspólnie sprawdzić, jak poszło.',
        'second' => 'Gdy tydzień się skończy, zwierzak zaśnie i nic złego nie może mu się stać. Raport z pierwszego tygodnia czeka w aplikacji PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'darmowy tydzień się skończył',
        'first' => 'Darmowy tydzień się skończył. Zwierzak śpi, jest bezpieczny i w tym czasie nie potrzebuje opieki.',
        'second' => 'Raport z tygodnia czeka w aplikacji PetPrep. Warto przejrzeć go razem z dzieckiem: co było łatwe, co trudne i kto rano pamiętał o zwierzaku. Tam też można zdecydować, czy kontynuować.',
    ],
    'child_inactive' => [
        'subject' => 'od 24 godzin nikt nie zadbał o zwierzaka',
        'first' => 'Od 24 godzin żadne dziecko nie zadbało o zwierzaka.',
        'second' => 'Jeśli to potrwa dłużej, zwierzak wkrótce trafi do wirtualnego schroniska i wyzwanie się skończy. Prosimy przypomnieć dziecku, żeby otworzyło aplikację. W podróży lub w razie choroby dziecka można włączyć pauzę w części dla rodziców.',
    ],
    'certificate' => [
        'subject' => 'wyzwanie ukończone, certyfikat jest gotowy',
        'first' => 'Wyzwanie zostało ukończone, a dziecko zdobyło Certyfikat odpowiedzialności. Gratulacje dla Was obojga!',
        'second' => 'Wystarczy otworzyć aplikację PetPrep, wpisać imiona i zapisać lub wydrukować certyfikat. Jest tam też raport z oceną opieki.',
    ],
    'report' => [
        'subject' => 'wyzwanie zakończone, raport jest gotowy',
        'first' => 'Wyzwanie się zakończyło. Tym razem nie wystarczyło to jeszcze na certyfikat, ale raport jasno pokazuje, co poszło dobrze, a co nie.',
        'second' => 'Raport czeka w aplikacji PetPrep. Warto przejrzeć go razem z dzieckiem, bo to dobra podstawa do rozmowy o prawdziwym zwierzaku.',
    ],
    'game_over' => [
        'subject' => 'zwierzak trafił do wirtualnego schroniska',
        'first' => 'Zwierzak trafił do wirtualnego schroniska, bo zbyt długo był bez niezbędnej opieki. Wyzwanie się zakończyło.',
        'second' => 'Żadnemu prawdziwemu zwierzęciu nic się nie stało, a PetPrep jest właśnie po to, żeby przekonać się o tym teraz. Raport czeka w aplikacji; warto spokojnie porozmawiać z dzieckiem o tym, co się stało.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Przypomnienia e-mail',
        'text' => 'Wysyłamy krótkie wiadomości o zwierzaku dziecka: gdy kończy się darmowy tydzień, gdy nikt nie dba o zwierzaka i gdy wyzwanie jest ukończone.',
        'turn_off' => 'Wyłącz przypomnienia',
        'off_title' => 'Przypomnienia są wyłączone',
        'off_text' => 'Nie będziemy już wysyłać tych wiadomości. Kody do logowania na konto będą nadal przychodzić.',
        'turn_on' => 'Włącz ponownie',
    ],
];
