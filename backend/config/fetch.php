<?php

/*
|--------------------------------------------------------------------------
| Fetch game (M5-R12, David 2026-12-06, GAMES_SPEC §4.5)
|--------------------------------------------------------------------------
| The dog learns to fetch from finished ball rounds; once it can, a ball
| round covers part of the day's step goal. Dogs only (cats never fetch).
| David chose "learn, then up to 40 %" on 2026-12-06.
*/

return [
    // Learning: each of the first N finished ball rounds of a pet-local day
    // adds this many percentage points (100 = learned → ~4 days at 3 × 10).
    'learn_per_round' => 10,
    'learn_rounds_per_day' => 3,

    // Once learned: one ball round adds this share of today's step goal …
    'steps_share_per_round' => 0.10,
    // … up to this share of the goal per pet-local day (60 % stays a real walk) …
    'steps_max_share' => 0.40,
    // … and at most one counted round per this many minutes (no tapping a
    // walk together in two minutes).
    'steps_gap_minutes' => 10,
];
