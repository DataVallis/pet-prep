<?php

/*
| Payments (M3-07 – M3-11, PAYMENTS_SPEC).
|
| `enforced` — kill switch for the payment lock (QA PR #67 B1). While false, an
| unpaid challenge pet stays playable: no payment lock (not at birth either —
| M3-13), no lock pushes, status stays "trial". Turn it on only when RevenueCat, the
| store products (`petprep_challenge_12w`), REVENUECAT_WEBHOOK_SECRET and an
| app build with the paywall are all live (DEPLOYMENT.md, release step).
*/

return [
    'enforced' => (bool) env('PAYMENTS_ENFORCED', false),

    /*
    | M6-T01 (TRIAL_SPEC, David 2026-12-07): the 7-day trial of the challenge for
    | app builds that declare `trial_v1` — one per family, at birth. `trial_enabled`
    | false = kill switch: new trial builds still get no free mutt, but no new trial
    | is granted (the pet waits for a purchase at birth, as before the trial).
    */
    'trial_enabled' => (bool) env('PAYMENTS_TRIAL_ENABLED', true),
    'trial_days' => max(1, (int) env('PAYMENTS_TRIAL_DAYS', 7)),
];
