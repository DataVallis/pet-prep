<?php

/*
|--------------------------------------------------------------------------
| AI media (fal.ai) — model profiles, budget caps, AI Lab
|--------------------------------------------------------------------------
|
| M4-02 / M4-07 / M4-08. Every fal.ai call goes through a named profile
| (App\Services\Media\MediaProfiles) and the spend guard
| (App\Services\Media\AiSpendGuard), which checks the daily / monthly cap
| BEFORE the HTTP call and records the estimated cost in ai_spend_ledger.
|
| Prices are fal.ai list prices checked on 2026-10-04 (see `source`). They are
| ESTIMATES used for caps and the AI Lab; the fal.ai invoice is the truth.
| Profiles whose endpoint or price could not be confirmed stay `enabled => false`.
|
| Pricing units:
|   image      — flat price per generated image (`usd`)
|   megapixel  — `usd` for the first megapixel, `usd_additional` for each further
|                started megapixel (fal rounds up)
|   second     — `usd` per second of generated video
|
| Production models (David, 2026-10-05): reference image = Nano Banana Pro,
| state videos = Kling 3.0 Pro (5 s, no audio). Switchable per env
| (AI_REFERENCE_IMAGE_PROFILE / AI_STATE_VIDEO_PROFILE) without a deploy.
|
| NOTE: the price belongs to the PROFILE, not to the endpoint. Overriding an
| endpoint with FAL_MODEL_* does not change `pricing` — if you point a profile
| at a different model, update its price here too (or add a new profile).
| Negative prices are rejected.
|
*/

return [

    // Profile used for a new pet's reference image (GeneratePetReferenceImage). David 2026-10-05.
    'reference_image_profile' => env('AI_REFERENCE_IMAGE_PROFILE', 'nano_banana_pro'),

    // Profile used for the pet state videos (SubmitPetStateVideo, M4-03). David 2026-10-05.
    'state_video_profile' => env('AI_STATE_VIDEO_PROFILE', 'kling_v3_pro'),

    // M5-R01: at a life-stage change the reference image is EDITED from the previous one
    // (image-to-image, same dog grows up). A disabled / unknown profile falls back to
    // text-to-image with the same seed + DNA prompt + stage cue.
    'stage_edit_profile' => env('AI_STAGE_EDIT_PROFILE', 'nano_banana_pro_edit'),

    /*
    | Which state videos a pet gets at birth (M4-03) — MediaEntitlementService.
    | Claude's proposal 2026-10-05, waiting for David: the free mutt gets the
    | reference image + `basic`; a breed with breed_configs.premium_unlock
    | (Border Collie / the paid challenge) gets `full`. Payments (M3) and AI
    | tokens (M4-09) plug into MediaEntitlementService later.
    | Values: PetStateEnum. `idle` must be in every set (fallback video).
    */
    'video_states' => [
        'basic' => ['idle', 'sleeping'],
        // M5-R02 (David 2026-10-06): + behaviour videos `accident` and `chewing` —
        // MediaEntitlementService keeps them only where the event can happen
        // (accident: non-legacy puppy; chewing: non-legacy dog).
        // M5-R06-07: + `scratching` (cats only; dogs never get it, cats never get accident / chewing).
        'full' => ['idle', 'sleeping', 'low_energy', 'hungry', 'sick', 'playing', 'accident', 'chewing', 'scratching'],
    ],

    /*
    | M5-T04 (David 2026-10-20, APP_REFINEMENT_SPEC §10): the clips each mini-game
    | shows (PetStateEnum values). A game starts only when every clip of this list
    | that the pet is entitled to (video_states above) is stored for it — its own
    | file or its shared look's (GameMediaReadiness). `idle` is listed because it
    | is the stage's fallback when the pet's tier has no `playing` clip.
    | play = the play endpoint (the dog's ball game and cuddles, dog + cat — one
    | stage), wand = the cat's feather wand. Long term (§10) every phase gets its
    | own clip — add it here.
    */
    'game_clips' => [
        'play' => ['playing', 'idle'],
        'wand' => ['idle', 'playing'],
    ],
    // M5-T10: + the phase clips of the game (PetPhaseClip groups) for a pet that gets
    // them (MediaEntitlementService::phaseClipsFor — state media version 3, both
    // switches on); others keep the list above. `play` needs its list above too (the
    // cuddles share the stage and play the `playing` loop); `wand` only its phases.
    // David 2026-10-28: a failed phase clip / pose keeps the game locked while
    // ActivityClipRetryService recovers it; David 2026-11-02: once that is exhausted the game
    // runs in SIMPLE mode (the list above, GameMediaReadiness::simpleGames()). `school` = the
    // school's clips — since 2026-10-28 a start condition of training too (422 `media_not_ready`).
    'game_phase_groups' => [
        'play' => ['ball'],
        'wand' => ['wand'],
        'school' => ['school'],
    ],

    /*
    | M5-T06 (David 2026-10-20, APP_REFINEMENT_SPEC §13): the ORDER the entitled
    | state videos are queued in (PetPreparationService::order). What the child
    | sees in the first minutes first — standing (idle), sleeping, eating
    | (hungry) — then the games (playing), then the rest. The reference image
    | always comes before every video (videos are made from it). Changes only
    | the order, never which states a pet gets (MediaEntitlementService) or
    | their number; states not listed keep their entitlement order at the end.
    */
    'preparation_order' => ['idle', 'sleeping', 'hungry', 'playing', 'low_energy', 'sick', 'accident', 'chewing', 'scratching'],

    /*
    | M5-T08 (APP_REFINEMENT_SPEC §7, David 2026-10-20 / 21): media per state.
    |  - KEY IMAGE per entitled state except `idle` (the reference image is the
    |    idle pose): an EDIT of the stage's reference image (`keyframe_profile`,
    |    Nano Banana Pro Edit — the same animal, room, light and framing).
    |  - State videos start from their key image and END on it (Kling 3.0 Pro
    |    `end_image_url`, see the profile) — a seamless loop (`recipe = loop`).
    |    A video profile without an end frame → `recipe = pose` (start frame
    |    only; the prompt asks to end in the pose).
    |  - TRANSITIONS: PetTransition values (start = key image A, end = key image
    |    B), played once by the app on a state change.
    | Who gets it: MediaEntitlementService::usesStateMedia() — a pet with the
    | full (purchased) set and `pets.state_media_version = 2` (new profiled
    | pets, a new purchase, admin "Upgrade to state media"). The free basic set
    | is unchanged (David 2026-10-21: no sleeping key image for free pets for
    | now). Extension points (M5-T09 / M5-T10 / M5-T11): ARCHITECTURE §7.
    */
    'state_media' => [
        // M5-T08b: only the default while /admin → Feature switches has no `state_media`
        // row (AppSettingsService::stateMedia()) — switch it in the panel, not here.
        'enabled' => filter_var(env('AI_STATE_MEDIA_ENABLED', true), FILTER_VALIDATE_BOOL),
        // M5-T09 / T10 (QA M2): only the default while /admin → Feature switches has no
        // `phase_clips` row (AppSettingsService::phaseClips()) — switch it in the panel.
        'phase_clips_enabled' => filter_var(env('AI_PHASE_CLIPS_ENABLED', true), FILTER_VALIDATE_BOOL),
        /*
        | Frugal clips (David 2026-10-30, AI cost — default OFF): only the default while
        | /admin → Feature switches has no `frugal_clips` row (AppSettingsService::frugalClips()).
        | On, only NEW media are made more cheaply (MediaEntitlementService::frugalClipsEnabled):
        |  A. one school attention clip — `school_sit_attention` serves come / place / potty
        |     too (MediaEntitlementService::FRUGAL_PHASE_SOURCES; identical prompt + frames);
        |  (B. `sleeping_to_idle` reversed with ffmpeg was DROPPED on 2026-10-30 — David: »looks
        |     like rewinding a tape«; it is made by fal again, `media:frugal-unreverse` replaces
        |     the reversed ones already made);
        |  C. the low-motion loops below are made `state_short` (3 s) and served as a seamless
        |     ffmpeg ping-pong (forward + reversed, ~6 s) under their usual `videos` key.
        | Stored media (4 attention clips, own sleeping_to_idle, 5 s loops) keep being served.
        */
        'frugal_clips_enabled' => filter_var(env('AI_FRUGAL_CLIPS_ENABLED', false), FILTER_VALIDATE_BOOL),
        'frugal' => [
            'short_loop_states' => ['sleeping', 'low_energy', 'sick'],
            // A stored loop of one of those states at most this long is a frugal short loop
            // (served as its ping-pong); every older 5 s loop is served as before.
            'short_loop_max_seconds' => 3.5,
        ],
        // QA #451 m7: zero-cost previews (`media:frugal-preview`) are deleted after this many hours
        // (scheduled `media:frugal-preview --prune`, daily).
        'frugal_preview_keep_hours' => (int) env('AI_FRUGAL_PREVIEW_KEEP_HOURS', 24),
        'keyframe_profile' => env('AI_KEYFRAME_PROFILE', 'nano_banana_pro_edit'),
        // Order = queue order, after every first-minutes clip (preparation_essentials).
        'transitions' => ['idle_to_sleeping', 'sleeping_to_idle'],
        /*
        | M5-T09 / M5-T10 (APP_REFINEMENT_SPEC §3 / §10, David 2026-10-21): PHASE clips of
        | the school (per command: attention → performing → success) and the games (dog
        | ball: waiting → running → fetching; cat wand: stalking → catching — `wand_pouncing` retired 2026-11-08, PetPhaseClip::RETIRED),
        | from / to POSE images (Nano Banana Pro Edit of the reference image). Order =
        | queue order after every home item (David 2026-10-28: home first — pose images
        | right behind the home key images, the clips once no home key image is on its way):
        | the games first, then the school; both stay locked until their clips are shown (2026-11-02: or
    | run in simple mode once their automatic recovery is exhausted). A group a pet cannot use
        | is skipped (school: training on; ball: dog; wand: cat) —
        | MediaEntitlementService::phaseClipsFor(). Remove a group here = it is not made.
        | On / off: the superadmin switch »School & game clips« (`app_settings.phase_clips`).
        */
        'phase_clips' => ['ball', 'wand', 'school'],
        /*
        | Clip length per purpose (seconds; David 2026-10-21): state loops and transitions
        | 5 s, school and game phase clips 3 s (−40 % at the same model). The video profile
        | must accept the length (`durations`); otherwise its own `duration_seconds` is used.
        */
        'clip_seconds' => [
            'state' => 5,
            'transition' => 5,
            'school' => 3,
            // David 2026-10-23: the school PERFORMING clips (sit / come / place / door) are 5 s
            // (a natural, unhurried movement into the pose — no morphing in the last frames).
            // Attention / success and every game clip stay 3 s. Existing 3 s performing clips
            // stay valid until regenerated; the app reads each stored clip's length
            // (`media.phase_seconds`).
            'school_performing' => 5,
            'game' => 3,
            // Frugal clips C (David 2026-10-30, switch `frugal_clips`): the low-motion loops
            // (`frugal.short_loop_states`) are generated 3 s and served as a ping-pong.
            'state_short' => 3,
            // M6-W03 (SHOP_SPEC §5): the clip of a bought item (bed / toys loop, bowls / treats once).
            'item' => 3,
        ],
    ],

    /*
    | M6-W03 »AI vsebine stvari« (SHOP_SPEC §5, David 2026-11-03) — Media\ItemMediaService.
    | Catalogue picture of a design = text-to-image (`picture_profile`, the object alone,
    | square); the animal with the item = an EDIT of the pet's / look's reference image of
    | the stage (`image_profile`, Nano Banana Pro Edit — its `image_urls` is a LIST, so the
    | design's catalogue picture is sent as a second reference: the same object in both
    | pictures); the clip = the state video profile at `state_media.clip_seconds.item`,
    | start frame only. Everything through FalGateway (purpose `item_media`, production
    | budget). Self-healing like ActivityClipRetryService: ≤ `max_auto_retries` retries per
    | failure chain ≥ `retry_after_minutes` after the failure; fal's `no_media_generated`
    | → the next prompt variant (never the identical request); then the item is shown
    | without its content and one Discord alert (counts only) is posted.
    */
    'item_media' => [
        'picture_profile' => env('AI_ITEM_PICTURE_PROFILE', 'nano_banana_pro'),
        'image_profile' => env('AI_ITEM_IMAGE_PROFILE', 'nano_banana_pro_edit'),
        'picture_aspect_ratio' => '1:1',
        'max_auto_retries' => 2,
        'retry_after_minutes' => 30,
        // David 2026-12-24 (ItemMediaHealer): content given up after its automatic tries gets one fresh
        // round this many hours later per entry ([] = never), for at most `heal_daily_usd` a day
        // (USD, worst case of the started rounds, budget timezone; 0 = off; inside the AI budget).
        'heal_after_hours' => [24, 72],
        'heal_daily_usd' => (float) env('AI_ITEM_HEAL_DAILY_USD', 5.0),
        // David 2026-12-08 (Bafo's bowls clip, item_media 89): Kling 3.0 Pro kept adding a collar to
        // one dog whatever the prompt / negative prompt said (8 tries; also cfg 0.9 and an end frame).
        // Kling 2.6 Pro made the same clip without it (tested 2026-12-08). Once a clip's check finds
        // gear on the animal, that row's next tries use this profile (5 s, 0.35 $). '' = off.
        'gear_fallback_video_profile' => env('AI_ITEM_GEAR_FALLBACK_VIDEO_PROFILE', 'kling_v26_pro'),
        // QA #1139 M2: the daily watchdog reports active pets whose treats (an ACTION item) have
        // been »preparing« for more than this many hours (ItemMediaService::watch()).
        'watchdog_hours' => 2,
        // Pass the design's catalogue picture to the item image edit as a 2nd reference image.
        'picture_as_reference' => true,
        // David 2026-11-19 (a big Dobermann lay ON TOP of a small bed): the item prompts name the
        // bed / bowl size for the breed's ADULT weight (breed_stage_params `adult_weight_kg`, upper
        // end — ItemMediaService::sizeOf()). First entry whose `max_kg` the weight does not exceed;
        // `bed_cm` = the bed's inside length. Prompt wording only — no game rule reads it. Dogs only.
        'size_classes' => [
            ['max_kg' => 10, 'class' => 'small', 'bed_cm' => 60],
            ['max_kg' => 25, 'class' => 'medium-sized', 'bed_cm' => 80],
            ['max_kg' => 40, 'class' => 'large', 'bed_cm' => 100],
            ['max_kg' => null, 'class' => 'extra-large', 'bed_cm' => 120],
        ],
    ],

    /*
    | Automatic clip quality check (David 2026-10-23, MediaQualityService): every downloaded
    | clip (state video, transition, school / game phase clip) is a CANDIDATE until it passes
    |  1. a free technical check (ffmpeg / ffprobe in the app image): duration, motion (mean
    |     frame difference — frozen clips had YDIF ~0.08 / 255), sudden jumps (max vs median
    |     frame difference), motion bunched up at the end (morph into the end frame) and, for a
    |     clip with an end frame, last frame vs the end image (SSIM);
    |  2. an AI vision check (`vision_profile`, fal through FalGateway, production budget,
    |     purpose quality_check) of ~6 frames against a fixed rubric.
    | Enforce: pass → the candidate becomes the servable file; fail → ONE automatic regeneration
    | (new fal request); a second fail → »Needs review« in /admin, not shown (the app's fallback).
    | Shadow (default until calibrated, QA #363 M1): verdict + metrics recorded, the clip is
    | always served. Serious (David 2026-12-24): like enforce, but only for a serious defect (people /
    | hands, gear, a second or wrong animal, a broken body, a frozen clip) and at most
    | `serious_daily_usd` of regenerations a day; minor faults are recorded and served.
    | Mode: /admin → Feature switches »Quality check« (app_settings `quality_check`).
    | Still images (David 2026-11-04, StillQualityService): key / pose / item key images and
    | catalogue pictures get the vision check BEFORE a video is made from them — own modes
    | `stills_mode` (items, default enforce) and `pet_stills_mode` (pet / look key + pose images,
    | default shadow — QA #736), ≤ `max_still_retries` regenerations with a new seed; `clip_ai`
    | switches the clip check's paid AI call. Life-stage reference images (David 2026-11-28) get
    | the »looks older« check (`stage_mode`, default shadow).
    */
    'quality_check' => [
        // QA #363 M1: off | shadow | serious | enforce — only the default while /admin → Feature switches has
        // no `quality_check` row. Shadow (record verdicts, always serve) until the thresholds below
        // are calibrated on production clips; David switches to enforce in the panel.
        'mode' => env('AI_QUALITY_CHECK_MODE', 'shadow'),
        // David 2026-12-24: daily cap (USD, estimated, budget timezone) of the automatic regenerations
        // of mode `serious`; over it the clip is served as in shadow. /admin → Feature switches wins.
        'serious_daily_usd' => (float) env('AI_QUALITY_SERIOUS_DAILY_USD', 5.0),
        'vision_profile' => env('AI_QUALITY_VISION_PROFILE', 'openrouter_vision_gemini_flash'),
        // Frames sent to the vision model (one contact sheet, `sheet_columns` per row).
        'frames' => 6,
        'sheet_columns' => 3,
        'sheet_frame_width' => 240,
        // ffmpeg / ffprobe binaries (production image: Debian `ffmpeg`, backend/docker/production).
        'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
        'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
        // Per ffmpeg / ffprobe call; the job's worst case (4 calls + vision) stays below its 85 s timeout.
        'timeout_seconds' => 12,
        'vision_timeout_seconds' => 30,
        // Technical thresholds (luma 0–255 on a 128 px wide grey copy). Env knobs so they can be
        // tuned from `media:quality-check --dry-run` numbers without a code change (QA #363 M1).
        'max_duration_drift_seconds' => (float) env('AI_QC_MAX_DURATION_DRIFT', 1.0),
        'min_mean_frame_diff' => (float) env('AI_QC_MIN_MEAN_DIFF', 0.25),
        // Clips that should barely move (QA measured a 2 px breathing motion at YDIF 0.06).
        'min_mean_frame_diff_low_motion' => (float) env('AI_QC_MIN_MEAN_DIFF_LOW_MOTION', 0.03),
        'low_motion_states' => ['sleeping', 'low_energy', 'sick'],
        'low_motion_phases' => ['ball_waiting', 'school_sit_attention', 'school_come_attention', 'school_place_attention', 'school_potty_attention'],
        'spike_min_frame_diff' => (float) env('AI_QC_SPIKE_MIN_DIFF', 12.0),
        'spike_ratio' => (float) env('AI_QC_SPIKE_RATIO', 8.0),
        // Share of all motion in the last 25 % of a clip WITH an end frame (morph into the end pose).
        'max_tail_motion_share' => (float) env('AI_QC_MAX_TAIL_SHARE', 0.7),
        // Last frame vs the end image (SSIM 0–1, 144 × 256 grey) for clips with an end frame.
        'min_end_frame_ssim' => (float) env('AI_QC_MIN_END_SSIM', 0.45),

        // David 2026-11-04 (StillQualityService): every generated key image, pose image, item key
        // image and catalogue item picture is checked by the vision model BEFORE a video is made from
        // it. Its own mode so the clip check can stay in shadow while it is calibrated:
        // off | shadow | enforce — only the default while /admin → Feature switches has no
        // `quality_check.stills_mode` (David: enforce). It applies to ITEM key images and catalogue
        // pictures; PET / look key and pose images have their own mode (QA #736 M2): shadow until
        // David has looked at the verdicts, then enforce.
        'stills_mode' => env('AI_QUALITY_STILLS_MODE', 'enforce'),
        'pet_stills_mode' => env('AI_QUALITY_PET_STILLS_MODE', 'shadow'),
        // David 2026-11-28: the »looks older« check of a life-stage reference image (previous stage +
        // new image, one vision call, StillQualityService::checkStageCandidate). off | shadow | enforce —
        // only the default while /admin → Feature switches has no `quality_check.stage_mode`. Shadow =
        // verdict recorded on the pet_media row, the image is always used, never a retry; enforce = up to
        // `max_still_retries` stage edits with the next prompt variant, then the last image is kept.
        'stage_mode' => env('AI_QUALITY_STAGE_MODE', 'shadow'),
        // QA #736 M3: the clip check's paid AI vision call (on / off; off = technical check alone).
        'clip_ai' => (bool) env('AI_QUALITY_CLIP_AI', true),
        // Cap of automatic regenerations one media:still-check run may start (each ≈ a $0.15 image +
        // its clip). The rest stay unchecked and are picked up by the next run.
        'max_recheck_regenerations' => (int) env('AI_QUALITY_MAX_RECHECK_REGENERATIONS', 10),
        // Automatic regenerations (new seed, next prompt variant where one exists) per chain after a
        // failed still (item clips: a failed technical OR — since 2026-11-19 — AI realism check; a clip
        // whose item is wrong regenerates its key image, which spends a try of BOTH chains — one shared
        // budget, never more than this per chain); then the self-healing fallback.
        'max_still_retries' => (int) env('AI_QUALITY_MAX_STILL_RETRIES', 2),
        // Item clips that should barely move (the bed: the animal sleeps) — low-motion threshold.
        'low_motion_items' => ['bed'],
        // David 2026-11-20: item clip KINDS that move calmly (the bowls' drinking clip: lapping, small
        // head movements) — the same low-motion threshold.
        'low_motion_item_kinds' => ['drink_clip'],
        // David 2026-11-19: the contact sheet of an ITEM clip for its AI realism check (fewer, larger
        // frames than a pet clip: a pasted / floating object shows in the detail). The clip's start
        // frame (its key image) is sent at full size next to it.
        'item_sheet' => ['frames' => 4, 'columns' => 2, 'frame_width' => 480],
    ],

    /*
    | M5-T06: while the image or one of these clips is still on its way the
    | apps show »Pripravljamo [ime] … to lahko traja nekaj minut«; after that
    | only the features still waiting say »… se še pripravlja«.
    */
    /*
    | ffmpeg-derived clips (school smooth playback 2026-10-28, frugal clips 2026-10-30 —
    | SchoolClipDerivativeService, FrugalClipPreview): every ffmpeg call runs niced with an
    | address-space cap (`prlimit --as`), and one heavy ffmpeg job runs at a time on the host
    | (cache lock SchoolClipDerivativeService::HEAVY_LOCK). Measured 2026-10-30: a full-size
    | (1076 × 1924, 24 fps) 5 s reverse fails at 1024 MB and works at 1536 MB (peak RSS ~645 MB).
    */
    'derivatives' => [
        'nice' => (int) env('MEDIA_DERIVATIVE_NICE', 19),
        'memory_limit_mb' => (int) env('MEDIA_DERIVATIVE_MEMORY_MB', 2048),
        // How long a derived-clip job waits for the heavy lock before it leaves the work to the
        // next 10-minute backfill (the job's own timeout is 85 s).
        'heavy_lock_wait_seconds' => (int) env('MEDIA_DERIVATIVE_LOCK_WAIT', 45),
    ],

    'preparation_essentials' => ['idle', 'sleeping', 'hungry'],

    /*
    | Stored video compression (David 2026-10-30, `media:compress`,
    | Media\VideoCompressionService): every stored AI clip (state video, loop,
    | transition, phase clip — the row owning the file) is re-encoded ONCE into a
    | new key `<name>-c.mp4` — H.264 High, yuv420p, CRF below, same resolution and
    | fps — and used only when it is `min_saving_percent` smaller AND looks the
    | same (mean SSIM ≥ `min_ssim`, every frame ≥ `min_frame_ssim`, same duration /
    | frame count). The original is deleted after `original_grace_minutes` (longer
    | than a signed media URL lives, ≤ 90 min). On / off is the superadmin
    | switch /admin → Feature switches (`app_settings.video_compression`, default
    | OFF); the scheduled run works in batches within `time_budget_seconds`.
    */
    'compression' => [
        'crf' => (int) env('MEDIA_COMPRESS_CRF', 21),
        'preset' => env('MEDIA_COMPRESS_PRESET', 'slow'),
        // New clips are compressed IN the pipeline before they are shown (David 2026-10-30):
        // fast preset + short per-call timeouts (CompressPetMediaCandidate has 85 s). Measured
        // 2026-10-30, 2 vCPU, synthetic 5 s 1076 × 1924 24 fps 23 Mbps: veryfast 4.1 s encode
        // + 2.2 s SSIM, -94 %, SSIM 0.992 (slow 10.4 s, -93 %, 0.993).
        'pipeline_preset' => env('MEDIA_COMPRESS_PIPELINE_PRESET', 'veryfast'),
        'pipeline_process_timeout_seconds' => (int) env('MEDIA_COMPRESS_PIPELINE_PROCESS_TIMEOUT', 20),
        'min_saving_percent' => (float) env('MEDIA_COMPRESS_MIN_SAVING_PERCENT', 30),
        'min_ssim' => (float) env('MEDIA_COMPRESS_MIN_SSIM', 0.98),
        'min_frame_ssim' => (float) env('MEDIA_COMPRESS_MIN_FRAME_SSIM', 0.95),
        // ffmpeg threads per encode and `nice` level — the CX23 has 2 vCPUs and also serves the API.
        'threads' => (int) env('MEDIA_COMPRESS_THREADS', 2),
        'nice' => (int) env('MEDIA_COMPRESS_NICE', 19),
        // Address-space cap per ffmpeg call (`prlimit --as`; 0 = none). Measured 2026-10-30: a
        // 1076 × 1924 encode at preset slow / 2 threads fails at 1024 MB, works at 1536 MB
        // (peak RSS ~570 MB) — 2048 MB leaves headroom on the CX23 (4 GB, shared with the API).
        'memory_limit_mb' => (int) env('MEDIA_COMPRESS_MEMORY_MB', 2048),
        // Per ffmpeg / ffprobe call (a 10 s 1080 × 1920 clip at `slow` stays well below).
        'process_timeout_seconds' => (int) env('MEDIA_COMPRESS_PROCESS_TIMEOUT', 300),
        // Scheduled run: stop starting new files after this many seconds.
        'time_budget_seconds' => (int) env('MEDIA_COMPRESS_TIME_BUDGET', 600),
        // Originals replaced by a compressed key are deleted after this (≥ 2 h > signed URL life).
        'original_grace_minutes' => (int) env('MEDIA_COMPRESS_ORIGINAL_GRACE_MINUTES', 180),
    ],

    /*
    | Our copy of every generated file (M4-05). fal.media URLs are never given
    | to the apps: a queued job downloads the result to a private disk and the
    | apps get signed, expiring URLs to GET /api/media/{media}.
    */
    'storage' => [
        // Where the files live (M4-05). PET_MEDIA_DISK=local (or the old value `pet_media`,
        // default) = the private local disk storage/app/pet-media (Docker volume app_storage);
        // `s3` = the private bucket of disk `pet_media_s3` (PET_MEDIA_S3_*, Hetzner Object
        // Storage). Any other value is taken as a disk name (tests). David switches it.
        'disk' => match ($petMediaDisk = (string) env('PET_MEDIA_DISK', 'pet_media')) {
            '', 'local' => 'pet_media',
            's3' => 'pet_media_s3',
            default => $petMediaDisk,
        },
        // media:move-to-object-storage copies FROM this local disk TO the object disk.
        'local_disk' => 'pet_media',
        'object_disk' => 'pet_media_s3',
        // Object storage: lifetime of the presigned URL GET /api/media/{media} redirects to
        // (seconds, 60–3600; never longer than the rest of our own signed URL's lifetime).
        'presigned_ttl_seconds' => min(3600, max(60, (int) env('PET_MEDIA_S3_URL_TTL_SECONDS', 300))),
        // petprep:reset-game-data (D17) empties the disk only when its root is
        // this directory (what scripts/reset-game-data.sh archives first).
        // null = storage_path('app/pet-media'); tests point it at the fake disk.
        'reset_expected_root' => null,
        'max_image_bytes' => (int) env('PET_MEDIA_MAX_IMAGE_MB', 25) * 1024 * 1024,
        'max_video_bytes' => (int) env('PET_MEDIA_MAX_VIDEO_MB', 60) * 1024 * 1024,
        // Must stay below the queue's retry_after (90 s) — StorePetMedia::$timeout is 85.
        'download_timeout_seconds' => min(80, (int) env('PET_MEDIA_DOWNLOAD_TIMEOUT', 60)),
        'image_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        // QuickTime (`ftypqt`) is accepted and stored as video/mp4 (PR #24 review m4).
        'video_mimes' => ['video/mp4', 'video/quicktime'],
        // Signed URL lifetime. URLs are bucketed (same URL for half the TTL) so a
        // state poll does not change the URI and restart the player; a URL is
        // valid for between TTL and 1.5 × TTL.
        'url_ttl_minutes' => max(10, (int) env('PET_MEDIA_URL_TTL_MINUTES', 60)),
        // Who sends the bytes of GET /api/media/{media} (M4-05b). `php` streams the
        // file from PHP (local dev, tests). `caddy`: PHP still checks signature +
        // authz, then answers with an empty body and an internal X-Accel-Redirect
        // header; Caddy intercepts it and serves the file from its read-only mount
        // of the storage volume (production default, set in compose.production.yaml).
        // Only applies to a local disk; an object disk (s3) always answers with a 302 to a
        // short-lived presigned bucket URL (the bytes never pass PHP or this server).
        'serve_via' => env('PET_MEDIA_SERVE_VIA', 'php') === 'caddy' ? 'caddy' : 'php',
        // fal fetches our stored reference image as the video start frame.
        'fal_fetch_ttl_minutes' => 360,
    ],

    /*
    | Shared look pool for free pets (M4-10, David 2026-10-09). A new profiled
    | pet of a free breed (premium_unlock = false: mutt, domestic cat) gets one
    | of `size` looks per breed instead of a unique DNA; a look's media are
    | generated once and reused by every pet of the look (0 $ per later pet).
    | The pool fills lazily (a new look per new free pet until it is full).
    | Off → every new pet gets a unique DNA v2 again (existing pool pets keep
    | their look).
    */
    'look_pool' => [
        'enabled' => filter_var(env('AI_LOOK_POOL_ENABLED', true), FILTER_VALIDATE_BOOL),
        'size' => max(1, (int) env('AI_LOOK_POOL_SIZE', 20)),
    ],

    // Pet DNA version for NEW pets: 2 = unique trait sampling (M4-08), 1 = pre-M4 fixed anchors.
    // Existing pets keep the DNA they were born with.
    'pet_dna_version' => (int) env('AI_PET_DNA_VERSION', 2),

    'budget' => [
        // Production caps (reference images, state videos). The AI Lab does NOT count
        // here — it has its own budget below, so lab runs can never starve new pets.
        // Estimated USD; a call that would exceed either cap is refused (fail closed).
        'daily_usd' => (float) env('AI_DAILY_BUDGET_USD', 5),
        'monthly_usd' => (float) env('AI_MONTHLY_BUDGET_USD', 50),
        // Day / month boundaries for the caps (operations clock, not a family clock).
        'timezone' => env('AI_BUDGET_TIMEZONE', 'UTC'),
    ],

    'lab' => [
        'enabled' => (bool) env('AI_LAB_ENABLED', true),
        'max_samples' => 4,
        // Hard ceiling for one lab run, on top of the lab caps.
        'max_run_usd' => (float) env('AI_LAB_MAX_RUN_USD', 3),
        // Separate lab budget (estimated USD), counted only over purpose = lab.
        'daily_usd' => (float) env('AI_LAB_DAILY_USD', 3),
        'monthly_usd' => (float) env('AI_LAB_MONTHLY_USD', 30),
        // Video run "Custom motion prompt" (David 2026-10-20: compare models for the
        // upcoming training ("school") and game clips). Max length of the free text.
        'motion_prompt_max_chars' => 500,
        // Presets that fill the custom motion prompt. Species-specific; the lab
        // prefixes "The same <breed + traits> as in the image," and appends the
        // species' video style (static camera, no people, …). No child data.
        'motion_presets' => [
            'dog' => [
                'sit_hold' => 'sits on command, then holds the sit looking up at the camera',
                'recall' => 'comes running toward the camera and stops',
                'mat_down' => 'walks to a mat and lies down on it',
                'ball_chase' => 'waits alert, then sprints after a thrown ball off-frame',
                'ball_return' => 'trots back holding a ball in its mouth',
            ],
            'cat' => [
                'wand_pounce' => 'crouches, wiggles and pounces at a feather wand',
            ],
        ],
    ],

    /*
    | Breed portraits for the website animal register (M5-R11, David 2026-10-10):
    | `artisan breeds:portraits` — one AI-generated photo per register breed,
    | labelled "AI-generated photo" on the website. Charged to the AI Lab budget
    | (purpose = lab), never the production budget. No child or pet data in any prompt.
    |
    | `traits`: per breed, trait values that replace the automatic pick (the option with
    | the highest weight in config/breed_appearance.php, the first one on a tie). Each
    | value must be one of the breed's options. Labrador: yellow — David 2026-10-10
    | ("Labrador: yellow"); the weights tie black and yellow, black is listed first.
    */
    'breed_portraits' => [
        // Longest side of the stored WebP (never upscaled; the model's square size if smaller).
        'max_size' => 1200,
        'webp_quality' => 88,
        // `breeds:portraits --colours` (David 2026-10-26): image-EDIT profile that recolours the
        // default portrait into every other standard coat colour (config/breed_colours.php).
        'colour_profile' => env('AI_BREED_PORTRAIT_COLOUR_PROFILE', 'nano_banana_pro_edit'),
        // Where the website serves the portraits (public/animals/<species>/…): the app's colour
        // picker shows them (GET /api/breeds colours[].image_url, David 2026-11-16), paths from
        // the generated config/breed_colour_images.php. No trailing slash.
        'public_base_url' => rtrim((string) env('BREED_PORTRAIT_PUBLIC_URL', 'https://petprep.si/animals'), '/'),
        'traits' => [
            'labrador_retriever' => ['coat_color' => 'yellow'],
        ],
    ],

    'profiles' => [

        /*
        | Vision LLM of the quality check (clips since 2026-10-23, still images since 2026-11-04).
        | fal's OpenRouter router: endpoint `openrouter/router/vision` — schema checked on
        | https://fal.ai/models/openrouter/router/vision/api (2026-10-23, 2026-11-04, again 2026-12-03):
        | prompt (required), model (required), system_prompt, image_urls (list), pdf_urls, reasoning
        | (bool, "whether reasoning should be included in the final answer"), temperature, max_tokens,
        | enable_web_search; output `output` (text) + `usage` {prompt_tokens, completion_tokens, cost}.
        | No JSON mode — the rubric asks for JSON.
        | MODEL (David 2026-12-03): google/gemini-3.8-flash, env AI_QUALITY_VISION_MODEL. The earlier
        | google/gemini-2.5-flash was retired on OpenRouter (~2026-12-02, fal answered 422 "no provider
        | serves this model anymore"), so every check failed open and nothing was AI-checked.
        | `reasoning` => true is REQUIRED (live call 2026-12-03): without it fal sends reasoning off
        | and answers 422 "Reasoning is mandatory for this endpoint and cannot be disabled" for
        | gemini-3.8-flash. With it the answer is the rubric JSON in a ```json fence (parse() takes the
        | last fence / last complete object). Thinking tokens count WITHIN max_tokens.
        | MEASURED (live fal calls 2026-12-03): a still check (1 image) = 1 164 input + 173 output
        | tokens, usage.cost $0.0015; a clip check (3 images: contact sheet + reference + end frame,
        | 6-key rubric) = 3 435 input + 596 output tokens, usage.cost $0.0048 — with max_tokens 600 that
        | answer was CUT OFF mid-JSON (ai_status error "Vision answer was not the rubric JSON", fails
        | open, never retried — QA PR #1749). Hence max_tokens 2000.
        | PRICE (https://openrouter.ai/google/gemini-3.8-flash, researched 2026-12-03): fal bills per
        | token at the OpenRouter rate — $0.75 / 1M input (images too) + $3.75 / 1M output tokens.
        | That is an introductory rate: from 2027-01-01 it is the list price, $1.50 / $7.50 (2026-12-25).
        | `usd` is the per-call RESERVATION = the upper bound: ≤ 4 500 input + 2 000 output tokens =
        | 4 500 × 1.50 / 1M + 2 000 × 7.50 / 1M = $0.02175 → $0.022 (set a few days early; it was $0.011
        | at the introductory rate). The reported usage.cost of every call is stored with its check
        | (measured at the old rate: still ≈ $0.0015, clip ≈ $0.005; double from 2027-01-01).
        | Raise max_tokens only together with `usd`.
        */
        'vision' => [
            'openrouter_vision_gemini_flash' => [
                'label' => 'Gemini 3.8 Flash via fal OpenRouter vision (quality check)',
                'endpoint' => env('FAL_MODEL_OPENROUTER_VISION', 'openrouter/router/vision'),
                'enabled' => filter_var(env('AI_QUALITY_VISION_ENABLED', true), FILTER_VALIDATE_BOOL),
                'verified' => true,
                'lab' => false,
                'source' => 'https://fal.ai/models/openrouter/router/vision/api + https://openrouter.ai/google/gemini-3.8-flash (2026-12-03: per token at $0.75 / 1M in, $3.75 / 1M out; 2026-12-25: list price $1.50 / $7.50 from 2027-01-01; replaced google/gemini-2.5-flash, retired on OpenRouter ~2026-12-02)',
                'pricing' => ['unit' => 'request', 'usd' => 0.022],
                'params' => [
                    'model' => env('AI_QUALITY_VISION_MODEL', 'google/gemini-3.8-flash'),
                    'temperature' => 0,
                    'max_tokens' => 2000,
                    'reasoning' => true,
                ],
            ],
        ],

        /*
        | Text LLM of the real pet's AI assistant (M6-A01). Schema of `openrouter/router` read
        | 2026-12-25: prompt + model required, system_prompt, temperature, max_tokens, reasoning;
        | output `output` + `usage`. Same model as the vision check, so `reasoning` must be on and
        | its tokens count within max_tokens. `usd` = the per-call reservation at the LIST price
        | ($1.50 / 1M in, $7.50 / 1M out; the 50 % discount is announced to end 2027-01-01):
        | 6 000 in + 1 500 out = $0.02025 → $0.021. Measured 2026-12-25 on 30 real answers (M6-A03):
        | $0.0049 on average, $0.0085 at most, up to 998 output tokens.
        | With the care base (2026-12-26, 10 answers, M6-A03b): $0.0070 on average, $0.0087 at most, up to
        | 1 017 output tokens; these already count at the list price.
        */
        'text' => [
            'openrouter_assistant' => [
                'label' => 'Gemini 3.8 Flash via fal OpenRouter (real pet assistant)',
                'endpoint' => 'openrouter/router',
                'enabled' => filter_var(env('ASSISTANT_AI_ENABLED', true), FILTER_VALIDATE_BOOL),
                'verified' => true,
                'lab' => false,
                'source' => 'https://fal.ai/models/openrouter/router/api (2026-12-25)',
                'pricing' => ['unit' => 'request', 'usd' => 0.021],
                'params' => [
                    'model' => env('ASSISTANT_MODEL', 'google/gemini-3.8-flash'),
                    'temperature' => 0.2,
                    'max_tokens' => 1500,
                    'reasoning' => true,
                ],
            ],
        ],

        'image' => [

            // Pre-M4 default (FalAiService::MODEL_IMAGE), kept for the lab and as a cheap fallback.
            'flux_schnell' => [
                'label' => 'FLUX.1 [schnell] (fast/cheap)',
                'endpoint' => env('FAL_MODEL_FLUX_SCHNELL', 'fal-ai/flux/schnell'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/flux/schnell (2026-10-04: $0.003 per megapixel, rounded up)',
                'pricing' => ['unit' => 'megapixel', 'usd' => 0.003],
                'width' => 1024,
                'height' => 1024,
                'supports_negative_prompt' => false,
                'supports_seed' => true,
                'params' => [
                    'image_size' => ['width' => 1024, 'height' => 1024],
                    'num_inference_steps' => 4,
                    'num_images' => 1,
                    'enable_safety_checker' => true,
                ],
            ],

            'flux2_pro' => [
                'label' => 'FLUX.2 [pro] (Black Forest Labs)',
                'endpoint' => env('FAL_MODEL_FLUX2_PRO', 'fal-ai/flux-2-pro'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/flux-2-pro (2026-10-04: $0.03 first MP, $0.015 each additional MP)',
                'pricing' => ['unit' => 'megapixel', 'usd' => 0.03, 'usd_additional' => 0.015],
                // fal preset portrait_16_9 = 576 x 1024 (9:16 for the phone; video models keep the image's ratio).
                'width' => 576,
                'height' => 1024,
                'supports_negative_prompt' => false,
                'supports_seed' => true,
                'params' => [
                    'image_size' => 'portrait_16_9',
                    'safety_tolerance' => '2',
                    'enable_safety_checker' => true,
                    'output_format' => 'jpeg',
                ],
            ],

            // Production default since 2026-10-05 (David). Schema checked on
            // https://fal.ai/models/fal-ai/nano-banana-pro/api (2026-10-05): prompt, num_images,
            // seed, aspect_ratio, output_format, safety_tolerance, resolution (1K|2K|4K);
            // no negative_prompt (the DNA prompt states "no people, no text, …" itself).
            'nano_banana_pro' => [
                'label' => 'Nano Banana Pro (Google Gemini image)',
                'endpoint' => env('FAL_MODEL_NANO_BANANA_PRO', 'fal-ai/nano-banana-pro'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/nano-banana-pro (2026-10-04: $0.15 per image, 4K double)',
                'pricing' => ['unit' => 'image', 'usd' => 0.15],
                'width' => 576,
                'height' => 1024,
                'supports_negative_prompt' => false,
                'supports_seed' => true,
                'params' => [
                    'num_images' => 1,
                    'aspect_ratio' => '9:16',
                    'resolution' => '1K',
                    'output_format' => 'jpeg',
                    'safety_tolerance' => '2',
                ],
            ],

            // M5-R01 stage transitions (image-to-image). Endpoint, schema and price checked on
            // https://fal.ai/models/fal-ai/nano-banana-pro/edit/api (2026-10-05): prompt (required),
            // image_urls (list, required), num_images, seed, aspect_ratio (auto|…|9:16),
            // resolution (1K|2K|4K), output_format, safety_tolerance; output images[].url.
            // $0.15 per image (4K double). Not in the AI Lab (needs an input image).
            'nano_banana_pro_edit' => [
                'label' => 'Nano Banana Pro Edit (image-to-image, stage growth)',
                'endpoint' => env('FAL_MODEL_NANO_BANANA_PRO_EDIT', 'fal-ai/nano-banana-pro/edit'),
                'enabled' => true,
                'verified' => true,
                'lab' => false,
                'source' => 'https://fal.ai/models/fal-ai/nano-banana-pro/edit (2026-10-05: $0.15 per image, 4K double)',
                'pricing' => ['unit' => 'image', 'usd' => 0.15],
                'width' => 576,
                'height' => 1024,
                'image_param' => 'image_urls',
                'supports_negative_prompt' => false,
                'supports_seed' => true,
                'params' => [
                    'num_images' => 1,
                    'aspect_ratio' => '9:16',
                    'resolution' => '1K',
                    'output_format' => 'jpeg',
                    'safety_tolerance' => '2',
                ],
            ],

            'seedream_v5_lite' => [
                'label' => 'Seedream 5.0 Lite (ByteDance)',
                'endpoint' => env('FAL_MODEL_SEEDREAM', 'fal-ai/bytedance/seedream/v5/lite/text-to-image'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/bytedance/seedream/v5/lite/text-to-image/api + https://fal.ai/learn/tools/nano-banana-vs-seedream (2026-10-04: $0.035 per image)',
                'pricing' => ['unit' => 'image', 'usd' => 0.035],
                'width' => 576,
                'height' => 1024,
                'supports_negative_prompt' => false,
                'supports_seed' => true,
                'params' => [
                    'image_size' => 'portrait_16_9',
                    'num_images' => 1,
                    'enable_safety_checker' => true,
                ],
            ],
        ],

        'video' => [

            // Production default since 2026-10-05 (David). Schema checked on
            // https://fal.ai/models/fal-ai/kling-video/v3/pro/image-to-video/api (2026-10-05):
            // start_image_url, prompt, duration (3–15), generate_audio, negative_prompt, cfg_scale.
            // There is NO resolution / aspect_ratio input: the clip follows the start image
            // (9:16 from Nano Banana Pro) at Kling Pro's native resolution — "720p" cannot be requested.
            // M5-T08: END FRAME `end_image_url` (string, optional, "URL of the image to be used for
            // the end of the video"; there is no `tail_image_url`) — checked on
            // https://fal.ai/docs/model-api-reference/video-generation-api/kling-video-v3-pro on 2026-10-21.
            // Used for seamless state loops (end = start key image) and transitions (end = target pose).
            'kling_v3_pro' => [
                'label' => 'Kling 3.0 Pro image-to-video (audio off)',
                'endpoint' => env('FAL_MODEL_KLING_V3_PRO', 'fal-ai/kling-video/v3/pro/image-to-video'),
                'enabled' => true,
                'verified' => true,
                'source' => 'fal pricing API 2026-12-05: $0.14/s (billed; David »ja« 2026-12-05). Public page https://fal.ai/models/fal-ai/kling-video/v3/pro/image-to-video still shows $0.112/s audio off, $0.168/s audio on',
                'pricing' => ['unit' => 'second', 'usd' => 0.14],
                'duration_seconds' => 5,
                // fal `duration` enum "3" … "15" (checked 2026-10-20 on the /api page). AI Lab override only.
                'durations' => range(3, 15),
                'image_param' => 'start_image_url',
                'end_image_param' => 'end_image_url',
                'supports_negative_prompt' => true,
                'params' => [
                    'duration' => '5',
                    'generate_audio' => false,
                    'cfg_scale' => 0.5,
                ],
            ],

            // AI Lab comparison candidate (2026-10-20), NOT a production profile.
            // Endpoint, schema and price checked on
            // https://fal.ai/models/fal-ai/kling-video/v3/standard/image-to-video (+ /api) on 2026-10-20:
            // start_image_url (required), prompt, duration "3"–"15" (default "5"), generate_audio
            // (default true → we send false), negative_prompt, cfg_scale (default 0.5); no aspect_ratio
            // (the clip follows the start image). $0.084/s audio off, $0.126/s audio on ($0.154/s voice control).
            'kling_v3_standard' => [
                'label' => 'Kling 3.0 Standard image-to-video (audio off)',
                'endpoint' => env('FAL_MODEL_KLING_V3_STANDARD', 'fal-ai/kling-video/v3/standard/image-to-video'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/kling-video/v3/standard/image-to-video (2026-10-20: $0.084/s audio off, $0.126/s audio on)',
                'pricing' => ['unit' => 'second', 'usd' => 0.084],
                'duration_seconds' => 5,
                'durations' => range(3, 15),
                'image_param' => 'start_image_url',
                'supports_negative_prompt' => true,
                'params' => [
                    'duration' => '5',
                    'generate_audio' => false,
                    'cfg_scale' => 0.5,
                ],
            ],

            'kling_v26_pro' => [
                'label' => 'Kling 2.6 Pro image-to-video (audio off)',
                'endpoint' => env('FAL_MODEL_KLING_V26_PRO', 'fal-ai/kling-video/v2.6/pro/image-to-video'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/kling-video/v2.6/pro/image-to-video (2026-10-04: $0.07/s audio off, $0.14/s audio on)',
                'pricing' => ['unit' => 'second', 'usd' => 0.07],
                'duration_seconds' => 5,
                // fal `duration` enum "5" | "10" (checked 2026-10-20 on the /api page).
                'durations' => [5, 10],
                'image_param' => 'start_image_url',
                'supports_negative_prompt' => true,
                'params' => [
                    'duration' => '5',
                    'generate_audio' => false,
                ],
            ],

            'veo31_fast' => [
                'label' => 'Veo 3.1 Fast image-to-video (720p, audio off)',
                'endpoint' => env('FAL_MODEL_VEO31_FAST', 'fal-ai/veo3.1/fast/image-to-video'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/veo3.1/fast/image-to-video (2026-10-04: $0.10/s without audio at 720p/1080p)',
                'pricing' => ['unit' => 'second', 'usd' => 0.10],
                'duration_seconds' => 4,
                // fal `duration` enum "4s" | "6s" | "8s" (checked 2026-10-20 on the /api page).
                'durations' => [4, 6, 8],
                'image_param' => 'image_url',
                'supports_negative_prompt' => true,
                'params' => [
                    'duration' => '4s',
                    'aspect_ratio' => '9:16',
                    'resolution' => '720p',
                    'generate_audio' => false,
                    'safety_tolerance' => '2',
                ],
            ],

            'veo31_lite' => [
                'label' => 'Veo 3.1 Lite image-to-video (720p, audio off)',
                'endpoint' => env('FAL_MODEL_VEO31_LITE', 'fal-ai/veo3.1/lite/image-to-video'),
                'enabled' => true,
                'verified' => true,
                'source' => 'https://fal.ai/models/fal-ai/veo3.1/lite/image-to-video (2026-10-04: $0.03/s 720p without audio, $0.05/s 1080p without audio)',
                'pricing' => ['unit' => 'second', 'usd' => 0.03],
                'duration_seconds' => 4,
                // fal `duration` enum "4s" | "6s" | "8s" (checked 2026-10-20 on the /api page).
                'durations' => [4, 6, 8],
                'image_param' => 'image_url',
                'supports_negative_prompt' => true,
                'params' => [
                    'duration' => '4s',
                    'aspect_ratio' => '9:16',
                    'resolution' => '720p',
                    'generate_audio' => false,
                    'safety_tolerance' => '2',
                ],
            ],
        ],
    ],
];
