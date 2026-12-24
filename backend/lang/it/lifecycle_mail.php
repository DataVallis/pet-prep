<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Fine della settimana di prova',
    'days_label' => 'Giorni in cui tuo figlio o tua figlia si è preso cura dell\'animale',
    'opt_out' => 'Non inviatemi più promemoria',
    'trial_ending' => [
        'subject' => 'la settimana gratuita sta per finire',
        'first' => 'La settimana gratuita con l\'animale sta per finire. È un buon momento per guardare insieme com\'è andata.',
        'second' => 'Quando la settimana finisce, l\'animale si addormenta e non può succedergli nulla di male. Il resoconto della prima settimana ti aspetta nell\'app PetPrep.',
    ],
    'trial_ended' => [
        'subject' => 'la settimana gratuita è finita',
        'first' => 'La settimana gratuita è finita. L\'animale dorme, è al sicuro e mentre dorme non ha bisogno di cure.',
        'second' => 'Il resoconto della settimana ti aspetta nell\'app PetPrep. Guardatelo insieme: cosa è stato facile, cosa difficile e chi si è ricordato dell\'animale al mattino. Lì decidi anche se continuare.',
    ],
    'child_inactive' => [
        'subject' => 'da 24 ore nessuno si prende cura dell\'animale',
        'first' => 'Da 24 ore nessun bambino si prende cura dell\'animale.',
        'second' => 'Se continua così, l\'animale andrà presto nel rifugio virtuale e la sfida finirà. Ricorda a tuo figlio o tua figlia di aprire l\'app. Se siete in viaggio o c\'è una malattia, attiva la pausa nella sezione genitori dell\'app.',
    ],
    'certificate' => [
        'subject' => 'sfida completata, il certificato è pronto',
        'first' => 'La sfida è completata e il Certificato di responsabilità è stato guadagnato. Congratulazioni a entrambi!',
        'second' => 'Apri l\'app PetPrep, inserisci i nomi e salva o stampa il certificato. Lì trovi anche il resoconto con il punteggio di cura.',
    ],
    'report' => [
        'subject' => 'sfida conclusa, il resoconto è pronto',
        'first' => 'La sfida è conclusa. Questa volta non è bastato per il certificato, ma il resoconto mostra chiaramente cosa è andato bene e cosa no.',
        'second' => 'Apri il resoconto nell\'app PetPrep e guardatelo insieme. È una buona base per parlare di un animale vero.',
    ],
    'game_over' => [
        'subject' => 'l\'animale è andato nel rifugio virtuale',
        'first' => 'L\'animale è andato nel rifugio virtuale perché è rimasto troppo a lungo senza le cure essenziali. La sfida è finita.',
        'second' => 'Nessun animale vero ha sofferto, e PetPrep serve proprio a scoprirlo adesso. Il resoconto ti aspetta nell\'app; parlate con calma di quello che è successo.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Promemoria via e-mail',
        'text' => 'Ti inviamo brevi e-mail sull\'animale di tuo figlio o tua figlia: quando finisce la settimana gratuita, quando nessuno se ne prende cura e quando la sfida è completata.',
        'turn_off' => 'Disattiva i promemoria',
        'off_title' => 'I promemoria sono disattivati',
        'off_text' => 'Non ti invieremo più queste e-mail. Continuerai a ricevere i codici per accedere al tuo account.',
        'turn_on' => 'Riattiva',
    ],
];
