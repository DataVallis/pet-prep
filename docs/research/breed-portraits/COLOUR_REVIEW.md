# Colour variants needing David

Colours the nightly colour backfill (ADD_BREED_RUNBOOK.md §8c) could not get right after one redo. They are **not**
committed (no photo is better than a wrong one — the picker and the breed page show none for them). A breed listed
here with `needs-david` is skipped by the backfill until David decides (delete the row to let the task retry).

**2026-12-06 (David: »Poskusimo še enkrat z boljšim opisom«):** every row below was retried once with a per breed + colour hint (`BreedPortraitService::BREED_COLOUR_HINTS`); rows whose retry was approved are removed, rows still listed failed the retry too.

| Breed | Colour | Status | Reason | Run(s) | Date |
|---|---|---|---|---|---|
| australian_shepherd | red | needs-david | Both edits came out as red merle (dark mottled patches) instead of solid red; red merle is a separate colour. | 43972750239, 43974524993 | 2026-11-16 |
| shetland_sheepdog | black-tan | needs-david | Both edits kept the full white collar, frill, chest and legs — indistinguishable from the tricolour variant; no separate black-and-tan look. | 44414224935, 44416023069 | 2026-11-18 |
| hungarian_vizsla | dark-sandy-gold | needs-david | Both edits returned the russet-gold portrait unchanged (mean coat colour identical) — no visible dark sandy gold. | 44631516939, 44633153271 | 2026-11-19 |
| papillon | lemon-white | needs-david | Both edits made the patches an unnatural olive / mustard green instead of pale lemon. | 44631516939, 44633153271 | 2026-11-19 |
| portuguese_water_dog | brown-white | needs-david | Both edits changed the dog itself (head, tail carriage, legs, framing) instead of only the coat colour. | 44631516939, 44633153271 | 2026-11-19 |
| portuguese_water_dog | white | needs-david | Both edits changed the dog itself (different head, pose and crop) instead of only the coat colour. | 44631516939, 44633153271 | 2026-11-19 |
| ragdoll | chocolate-point | needs-david | Both edits returned the seal-point portrait unchanged (byte-identical file on the redo) — no lighter milk-chocolate points. | 44831297924, 44832970443 | 2026-11-20 |
| samoyed | white-biscuit | needs-david | Both edits (byte-identical on the redo) gave large saturated orange-tan body patches like a piebald, not pale biscuit shading on a white coat. | 45057141770, 45058090038 | 2026-11-22 |
| weimaraner | mouse-grey | needs-david | Both edits (byte-identical on the redo) returned the silver-grey portrait practically unchanged — no darker mouse-grey. | 45057141770, 45058090038 | 2026-11-22 |
| giant_schnauzer | black-silver | needs-david | Both edits (byte-identical on the redo) put a white chest blob and silver on only some legs (near front leg black) instead of symmetrical silver eyebrows, beard, chest and lower legs. | 45057141770, 45058090038 | 2026-11-22 |
| finnish_lapphund | wolf-sable | needs-david | Both edits (byte-identical on the redo) gave a warm brown-gold sable that looks like the `sable` variant — no cool grey wolf-sable banding. | 45093638196, 45093894254 | 2026-11-23 |
| irish_wolfhound | grey-brindle | needs-david | Both edits (redo practically identical) returned the grey portrait unchanged — no visible brindle striping. | 45282352195, 45283585758 | 2026-11-23 |
| cairn_terrier | brindle | needs-david | Both edits (redo practically identical) only darkened the face of the grey variant — looks like `grey`, no brindle striping or warm base. | 45282352195, 45283609294 | 2026-11-23 |
| bedlington_terrier | sandy | needs-david | Both edits gave a black nose; the FCI standard (S1035) asks for brown noses in sandies — coat colour itself was right. | 45346734251, 45347091933 | 2026-11-24 |
| bedlington_terrier | sandy-tan | needs-david | Both edits gave a black nose; the FCI standard (S1035) asks for brown noses in sandies — coat colour itself was right. | 45346734251, 45347091933 | 2026-11-24 |
| rat_terrier | red-white | needs-david | Both edits (byte-identical on the redo) gave an unnatural crimson / burgundy red and kept the tan points of the tricolour portrait — no natural red. | 45503655865, 45505686149 | 2026-11-24 |
| rat_terrier | fawn-white | needs-david | Both edits gave the same saturated orange-tan with a black nose as the `apricot-white` variant — no lighter dilute fawn. | 45503655865, 45505686149 | 2026-11-24 |
| kerry_blue_terrier | blue-black-points | needs-david | Both edits (redo practically identical) gave brownish, tan-looking lower legs instead of black points; tan is permitted only up to 18 months (FCI S1043) — no clean black points. | 45527508274, 45527823829 | 2026-11-25 |
| irish_terrier | red-wheaten | needs-david | Both edits (redo practically identical) came out a deeper, darker red than the red portrait instead of a lighter, wheaten-tinged red — the picker would show red wheaten as the darker colour. | 45539899518, 45540107404 | 2026-11-25 |
| bluetick_coonhound | blue-ticked | needs-david | Both edits kept the tan markings (eyebrows, cheeks, chest, lower legs) — practically the tan-marked portrait, no look without tan. | 45566405926, 45566643839 | 2026-11-25 |
| old_english_sheepdog | grizzle-white | needs-david | Both edits (byte-identical on the redo) returned the grey-and-white portrait practically unchanged — no visible grizzle. | 45906615151, 45908024916 | 2026-11-26 |
| lhasa_apso | sandy | needs-david | Both edits (byte-identical on the redo) returned the golden portrait practically unchanged — sandy would look the same as golden. | 45906615151, 45907859561 | 2026-11-26 |
| lhasa_apso | slate | needs-david | Both edits (byte-identical on the redo) gave a warm brownish grey practically identical to the `smoke` variant — no slate blue-grey. | 45906615151, 45907859561 | 2026-11-26 |
| leonberger | red-brown | needs-david | Both edits (byte-identical on the redo) practically identical to the `red` variant — no darker, browner red-brown. | 45906615151, 45908024916 | 2026-11-26 |
| tibetan_terrier | black | needs-david | Both edits of the 2026-11-17 breed run had a brownish muzzle and legs — reads as black-and-tan, not black (noted only in docs/breeds/tibetan-terrier.md until now). | 2026-11-17 breed run | 2026-11-28 |
| borzoi | red | needs-david | Both edits (redo practically identical) gave a deep red with a white blaze, chest, belly and legs — a red-and-white patched dog, not the solid red colour. | 46078418635, 46079518461 | 2026-11-28 |
| parson_russell_terrier | white-lemon | needs-david | Both edits made the patches an unnatural olive / mustard green instead of pale lemon. | 46078418635, 46079539724 | 2026-11-28 |
| afghan_hound | brindle | needs-david | Both edits painted bold, regular tiger stripes across the long silky coat — looks artificial, not a natural brindle. | 46078418635, 46079783367 | 2026-11-28 |
