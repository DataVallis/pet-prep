<?php

// M6-S01: `message` texts of POST /api/gift/redeem (logs / debugging — the website maps `error`). German (2026-12-13).
return [
    'invalid_request' => 'Bitte senden Sie einen gültigen Gutscheincode.',
    'invalid_code' => 'Dieser Gutscheincode ist uns nicht bekannt.',
    'expired' => 'Dieser Gutschein ist abgelaufen (Gutscheine gelten 12 Monate ab Kauf).',
    'refunded' => 'Dieser Gutschein ist nicht mehr gültig (erstattet oder storniert).',
    'unauthenticated' => 'Bitte melden Sie sich erneut an (die Anmeldung ist abgelaufen oder hier nicht gültig). Der Code wurde nicht verwendet.',
    'not_parent' => 'Nur ein Elternkonto mit Familie kann einen Gutschein einlösen. Der Code wurde nicht verwendet.',
    'already_redeemed' => 'Dieser Gutschein wurde bereits in einem anderen Familienkonto eingelöst.',
    'rate_limited' => 'Zu viele Versuche. Bitte versuchen Sie es später noch einmal.',
    'upstream_error' => 'Der Gutschein kann gerade nicht geprüft werden. Es wurde nichts verwendet.',
    'unavailable' => 'Das Einlösen von Gutscheinen ist gerade nicht möglich.',
];
