# Colour variants needing David

Colours the nightly colour backfill (ADD_BREED_RUNBOOK.md §8c) could not get right after one redo. They are **not**
committed (no photo is better than a wrong one — the picker and the breed page show none for them). A breed listed
here with `needs-david` is skipped by the backfill until David decides (delete the row to let the task retry).

**2026-12-06 (David: »Poskusimo še enkrat z boljšim opisom«):** every row below was retried once with a per breed + colour hint (`BreedPortraitService::BREED_COLOUR_HINTS`); rows whose retry was approved are removed, rows still listed failed the retry too.

| Breed | Colour | Status | Reason | Run(s) | Date |
|---|---|---|---|---|---|
| rat_terrier | fawn-white | needs-david | Both first edits: saturated orange-tan like `apricot-white`. 2026-12-06 retry with a breed hint: a cool greyish-lilac (isabella) with tan points on the face — reads as lilac, not fawn. | 45503655865, 45505686149, 47624540424 | 2026-12-06 |
| lhasa_apso | sandy | needs-david | All three edits (incl. the 2026-12-06 retry with a breed hint) returned the golden portrait practically unchanged — sandy would look the same as golden. | 45906615151, 45907859561, 47624540424 | 2026-12-06 |
