<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Ende der Probewoche',
    'days_label' => 'Tage, an denen Ihr Kind sich um das Tier gekümmert hat',
    'opt_out' => 'Keine Erinnerungen mehr senden',
    'trial_ending' => [
        'subject' => 'die kostenlose Woche endet bald',
        'first' => 'Die kostenlose Woche Ihres Kindes mit dem Tier ist fast vorbei. Ein guter Moment, um gemeinsam zu schauen, wie es gelaufen ist.',
        'second' => 'Wenn die Woche endet, schläft das Tier ein und es kann ihm nichts passieren. Der Bericht über die erste Woche wartet in der PetPrep-App auf Sie.',
    ],
    'trial_ended' => [
        'subject' => 'die kostenlose Woche ist vorbei',
        'first' => 'Die kostenlose Woche ist vorbei. Das Tier schläft, ist in Sicherheit und braucht währenddessen keine Pflege.',
        'second' => 'Der Bericht über die Woche wartet in der PetPrep-App. Gehen Sie ihn mit Ihrem Kind durch: Was war leicht, was schwer, und wer hat morgens an das Tier gedacht? Dort entscheiden Sie auch, ob es weitergeht.',
    ],
    'child_inactive' => [
        'subject' => 'seit 24 Stunden hat sich niemand um das Tier gekümmert',
        'first' => 'Seit 24 Stunden hat sich kein Kind um das Tier gekümmert.',
        'second' => 'Geht das so weiter, kommt das Tier bald ins virtuelle Tierheim und die Challenge endet. Erinnern Sie Ihr Kind daran, die App zu öffnen. Wenn Sie unterwegs sind oder Ihr Kind krank ist, schalten Sie im Elternbereich der App eine Pause ein.',
    ],
    'certificate' => [
        'subject' => 'die Challenge ist geschafft, das Zertifikat ist bereit',
        'first' => 'Die Challenge ist geschafft und Ihr Kind hat sich das Verantwortungszertifikat verdient. Herzlichen Glückwunsch Ihnen beiden!',
        'second' => 'Öffnen Sie die PetPrep-App, tragen Sie die Namen ein und speichern oder drucken Sie das Zertifikat. Dort finden Sie auch den Bericht mit der Pflegebewertung.',
    ],
    'report' => [
        'subject' => 'die Challenge ist beendet, der Bericht ist bereit',
        'first' => 'Die Challenge ist beendet. Für das Zertifikat hat es diesmal noch nicht gereicht, aber der Bericht zeigt klar, was gut lief und was nicht.',
        'second' => 'Öffnen Sie den Bericht in der PetPrep-App und gehen Sie ihn mit Ihrem Kind durch. Er ist eine gute Grundlage für ein Gespräch über ein echtes Haustier.',
    ],
    'game_over' => [
        'subject' => 'das Tier ist im virtuellen Tierheim',
        'first' => 'Das Tier ist ins virtuelle Tierheim gekommen, weil es zu lange ohne die nötigste Pflege war. Die Challenge ist beendet.',
        'second' => 'Kein echtes Tier ist zu Schaden gekommen, und genau dafür ist PetPrep da: das jetzt herauszufinden. Der Bericht wartet in der App; sprechen Sie mit Ihrem Kind in Ruhe darüber, was passiert ist.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Erinnerungen per E-Mail',
        'text' => 'Wir senden Ihnen kurze E-Mails über das Tier Ihres Kindes: wenn die kostenlose Woche endet, wenn sich niemand um das Tier kümmert und wenn die Challenge beendet ist.',
        'turn_off' => 'Erinnerungen ausschalten',
        'off_title' => 'Die Erinnerungen sind ausgeschaltet',
        'off_text' => 'Wir senden Ihnen diese E-Mails nicht mehr. Codes für die Anmeldung in Ihrem Konto erhalten Sie weiterhin.',
        'turn_on' => 'Wieder einschalten',
    ],
];
