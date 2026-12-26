<?php

/*
| AI assistant of »Moj pravi ljubljenček« (M6-A01, PHASE2_SPEC §7). On / off: /admin → Features.
| The model itself is the text profile in config/media.php (`profiles.text`).
*/
return [
    // Questions per family and family month (an emergency answer and a failed answer do not count).
    'monthly_messages' => (int) env('ASSISTANT_MONTHLY_MESSAGES', 100),

    // Messages older than this are deleted every night.
    'retention_days' => (int) env('ASSISTANT_RETENTION_DAYS', 90),

    // The longest single call with the phone receptionist (M6-A05).
    'max_call_seconds' => (int) env('ASSISTANT_MAX_CALL_SECONDS', 600),

    'profile' => env('ASSISTANT_PROFILE', 'openrouter_assistant'),

    // Its own ceiling for ALL families together, apart from the pet-media budget. Over it: no
    // answer, the question is given back (the fixed emergency rule keeps working).
    'budget' => [
        'daily_usd' => (float) env('ASSISTANT_DAILY_USD', 2),
        'monthly_usd' => (float) env('ASSISTANT_MONTHLY_USD', 20),
    ],
];
