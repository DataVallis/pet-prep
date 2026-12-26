<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | fal.ai — AI Media Generation Orchestrator
    |--------------------------------------------------------------------------
    | fal.ai handles Kling 3.0 (video generation) and Flux (image generation).
    | The Pet DNA architecture ensures 100% visual consistency across all
    | AI-generated images and videos by using a fixed seed + reference image.
    |
    */
    'fal_ai' => [
        'key' => env('FAL_AI_API_KEY'),
        // M5-T15: optional key with the `billing:usage:read` scope (fal presets
        // BILLING / READONLY / FULL) to read the account balance; empty → FAL_AI_API_KEY.
        'billing_key' => env('FAL_AI_BILLING_KEY'),
        // Webhooks are verified with fal.ai's ED25519 signature (no shared secret).
        'jwks_url' => env('FAL_AI_JWKS_URL', 'https://rest.fal.ai/.well-known/jwks.json'),
        'webhook_tolerance_seconds' => (int) env('FAL_AI_WEBHOOK_TOLERANCE', 300),
        // Media URLs we are willing to show to a child (host or any subdomain).
        'media_hosts' => array_filter(explode(',', (string) env('FAL_AI_MEDIA_HOSTS', 'fal.media'))),
    ],

    /*
    |--------------------------------------------------------------------------
    | RevenueCat — purchase webhook + challenge credits (M3-08 / M3-11)
    |--------------------------------------------------------------------------
    */
    'revenuecat' => [
        // The webhook's Authorization header value (RevenueCat → "Bearer <secret>").
        // Empty → POST /api/webhooks/revenuecat answers 503 and processes nothing (fail closed).
        'webhook_secret' => env('REVENUECAT_WEBHOOK_SECRET'),
        'public_key' => env('REVENUECAT_PUBLIC_KEY'),
        // Store product ids of the consumable 12-week challenge (PAYMENTS_SPEC P1),
        // comma-separated. A purchase of one of them = one challenge credit.
        'challenge_products' => array_values(array_filter(array_map('trim', explode(',', (string) env('REVENUECAT_CHALLENGE_PRODUCTS', 'petprep_challenge_12w'))))),
        // Chapters (CHAPTERS_SPEC §6, David 2026-12-05: chapter 2 »Najstnik« 19,99 €, chapter 3 »Starost«
        // 14,99 € — M6-C07): `product_id:chapter` pairs, comma-separated. A purchase = one chapter credit
        // (ChapterService), started by the parent.
        'chapter_products' => collect(explode(',', (string) env('REVENUECAT_CHAPTER_PRODUCTS', 'petprep_chapter_2:2,petprep_chapter_3:3')))
            ->map(fn (string $pair): array => array_map('trim', explode(':', $pair, 2)))
            ->filter(fn (array $p): bool => count($p) === 2 && $p[0] !== '' && ctype_digit($p[1]))
            ->mapWithKeys(fn (array $p): array => [$p[0] => (int) $p[1]])
            ->all(),
        // M6-C07e (CHAPTERS_SPEC §6, O3): the chapters 2 + 3 bundle (29,99 €) — `product_id:2+3` pairs,
        // comma-separated. A purchase = one chapter credit per listed chapter (same transaction).
        'chapter_bundles' => collect(explode(',', (string) env('REVENUECAT_CHAPTER_BUNDLES', 'petprep_chapters_2_3:2+3')))
            ->map(fn (string $pair): array => array_map('trim', explode(':', $pair, 2)))
            ->filter(fn (array $p): bool => count($p) === 2 && $p[0] !== '' && preg_match('/^\d+(\+\d+)+$/', $p[1]) === 1)
            ->mapWithKeys(fn (array $p): array => [$p[0] => array_map('intval', explode('+', $p[1]))])
            ->all(),
        // M6-P05 »Moj pravi ljubljenček« (PHASE2_SPEC §6 P7): the store SUBSCRIPTION products,
        // comma-separated: monthly assistant, monthly assistant + calls (created in the stores
        // 2026-12-26). Google sends `id:base_plan` — see RealPetAccess::isProduct / baseProduct.
        'real_pet_products' => array_values(array_filter(array_map('trim', explode(',', (string) env('REVENUECAT_REAL_PET_PRODUCTS', 'petprep_real_pet_monthly,petprep_real_pet_calls_monthly'))))),
        // M6-A05 call minutes, `product_id:minutes` pairs: per paid period of a subscription (the id
        // without Google's `:base_plan`), and packs that never expire.
        ...collect(['call_subscriptions' => (string) env('REVENUECAT_CALL_SUBSCRIPTIONS', 'petprep_real_pet_calls_monthly:10'), 'call_packs' => (string) env('REVENUECAT_CALL_PACKS', 'petprep_real_pet_minutes_10:10')])
            ->map(fn (string $list): array => collect(explode(',', $list))
                ->map(fn (string $pair): array => array_map('trim', explode(':', $pair, 2)))
                ->filter(fn (array $p): bool => count($p) === 2 && $p[0] !== '' && ctype_digit($p[1]))
                ->mapWithKeys(fn (array $p): array => [$p[0] => (int) $p[1]])
                ->all())
            ->all(),
        // M6-W02 »Želje« store products: `product_id:item_key` pairs, comma-separated.
        // A purchase of one of them = one wish credit (WishCreditService). Item keys:
        // bed, bowls, toy_1, toy_2, collar, treats, welcome_bundle (shop_items).
        'wish_products' => collect(explode(',', (string) env('REVENUECAT_WISH_PRODUCTS',
            'petprep_wish_bed:bed,petprep_wish_bowls:bowls,petprep_wish_toy_1:toy_1,petprep_wish_toy_2:toy_2,petprep_wish_collar:collar,'
            .'petprep_wish_treats_10:treats,petprep_wish_bundle_welcome:welcome_bundle')))
            ->map(fn (string $pair): array => array_map('trim', explode(':', $pair, 2)))
            ->filter(fn (array $p): bool => count($p) === 2 && $p[0] !== '' && $p[1] !== '')
            ->mapWithKeys(fn (array $p): array => [$p[0] => $p[1]])
            ->all(),
        // SANDBOX events are always stored; they grant / revoke only when this is true.
        'accept_sandbox' => (bool) env('REVENUECAT_ACCEPT_SANDBOX', env('APP_ENV', 'production') !== 'production'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe — website shop (M6-S09, WEBSITE_SALES_SPEC §3.4)
    |--------------------------------------------------------------------------
    | Stripe Managed Payments (Link is the merchant of record). Checkout Sessions
    | are created by POST /api/shop/checkout; payments, refunds and disputes arrive
    | at POST /api/webhooks/stripe (`Stripe-Signature`, HMAC-SHA256 of
    | "<t>.<raw body>"). No secret key / webhook secret → checkout 503 and webhook
    | 503 (fail closed). Secrets — never log or show them.
    */
    'stripe' => [
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'api_base' => rtrim((string) env('STRIPE_API_BASE', 'https://api.stripe.com'), '/'),
        // Pinned: payload shapes of the code below. The webhook endpoint uses the same version.
        'api_version' => env('STRIPE_API_VERSION', '2025-03-31.basil'),
        // Accept test-mode sessions and events (first dry run on production). Default false.
        'accept_test_mode' => (bool) env('STRIPE_ACCEPT_TEST_MODE', false),
        'webhook_tolerance_seconds' => 300,
        'timeout_seconds' => 15,
        'connect_timeout_seconds' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Parent sign-in with Google / Apple (M2-10c)
    |--------------------------------------------------------------------------
    | The apps send the provider's ID token to POST /api/auth/social; the API
    | accepts it only when its `aud` is one of these IDs. No secrets here:
    | client IDs / bundle ids are public identifiers.
    */
    'google' => [
        // OAuth client IDs (web, iOS, Android), comma-separated. Default = PetPrep's
        // own ids (public identifiers, David 2026-10-13); an explicitly empty
        // GOOGLE_CLIENT_IDS= disables Google sign-in (503 provider_disabled).
        'client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'GOOGLE_CLIENT_IDS',
            '1029107925972-jcets5rq4a03c00okr54e55jvluj2giv.apps.googleusercontent.com,'
            .'1029107925972-fm90sk3l07phkqbkfcnjli2jddp4bqfu.apps.googleusercontent.com,'
            .'1029107925972-42jsoh8vvtsjv4tk8398o4g1mrp94mib.apps.googleusercontent.com',
        ))))),
        // M6-S01b: the "PetPrep website" OAuth client (gift redeem page sign-in on
        // petprep.si), comma-separated. Accepted ONLY by POST /api/web/parent-session —
        // never by /api/auth/social; the app ids above are never accepted there.
        // Public identifier (default = PetPrep's website client, David 2026-11-11); an
        // explicitly empty GOOGLE_WEB_SIGNIN_CLIENT_IDS= → the website's Google button answers 503 provider_disabled.
        'web_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'GOOGLE_WEB_SIGNIN_CLIENT_IDS',
            '1029107925972-6kanm5f1u2bha65ua73e4m09fbjn4cp7.apps.googleusercontent.com',
        ))))),
        'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
    ],

    'apple' => [
        // Accepted `aud` values: the iOS bundle id (native Sign in with Apple) and,
        // later, a Services ID for Android / web. Comma-separated. Empty → disabled.
        'audiences' => array_values(array_filter(array_map('trim', explode(',', (string) env('APPLE_AUDIENCES', 'com.datavallis.petprep'))))),
        // M6-S01b: the Apple Services ID of the website sign-in (gift redeem page,
        // com.datavallis.petprep.web), comma-separated. Accepted ONLY by
        // POST /api/web/parent-session (never by /api/auth/social). Public identifier (default =
        // the registered Services ID, David 2026-11-11); explicitly empty → 503 provider_disabled.
        'web_audiences' => array_values(array_filter(array_map('trim', explode(',', (string) env('APPLE_WEB_SERVICES_IDS', 'com.datavallis.petprep.web'))))),
        'jwks_url' => 'https://appleid.apple.com/auth/keys',

        // Token revocation when a parent deletes the account (M2-10c, App Store
        // guideline 5.1.1(v)). Team / key ids are public identifiers (defaults);
        // the private key (.p8) is a SECRET — base64 of the whole file (one line)
        // or raw PEM with `\n` escapes. Without it revocation is skipped (logged),
        // the deletion itself still succeeds.
        'team_id' => env('APPLE_TEAM_ID', '48KD9937DT'),
        'key_id' => env('APPLE_KEY_ID', '2Z676BNQ7L'),
        'private_key' => env('APPLE_SIGN_IN_PRIVATE_KEY'),
        // client_id of the token / revoke calls = the iOS bundle id (empty → the
        // first of `audiences`, else com.datavallis.petprep).
        'client_id' => env('APPLE_CLIENT_ID'),
        'token_url' => 'https://appleid.apple.com/auth/token',
        'revoke_url' => 'https://appleid.apple.com/auth/revoke',
        // iOS app transfer to another team (docs/engineering/IOS_APP_TRANSFER.md A4 / C3):
        // apple:transfer-prepare / apple:transfer-complete.
        'user_migration_url' => 'https://appleid.apple.com/auth/usermigrationinfo',
    ],

    /*
    | M5-T19 (David 2026-10-24): admin alerts (AI budget, fal.ai balance) are also
    | posted to this Discord channel webhook. Secret — never log or show it.
    | Empty → no Discord posts (App\Services\Alerts\DiscordWebhook).
    */
    'discord' => [
        'alerts_webhook_url' => env('DISCORD_ALERTS_WEBHOOK_URL'),
    ],

    /*
    | M6-S10 (David 2026-11-17 »v ozadju en job, ki bo te maile shranjeval v klaviyo«): website
    | contacts and app parents (M6-S19) go to Klaviyo every hour (EmailContactKlaviyoSync). The private key is
    | a SECRET (Klaviyo → Settings → API keys, scopes read/write: Profiles, Lists, Segments,
    | Subscriptions, Data Privacy). Without the key nothing is sent. `list_id` is optional: an existing list to
    | use for early access instead of the one the sync creates.
    */
    'klaviyo' => [
        'private_key' => env('KLAVIYO_PRIVATE_KEY'),
        'list_id' => env('KLAVIYO_LIST_ID'),
        'base_url' => 'https://a.klaviyo.com',
        'revision' => '2026-10-15',
    ],

    /*
    | Google Analytics 4 of petprep.si, read-only, for the admin MCP (M5-13, docs/engineering/ADMIN_MCP.md).
    | `credentials` = base64 of the JSON key of a service account with the Viewer role. Empty → the tools say so.
    */
    'google_analytics' => [
        'property_id' => env('GOOGLE_ANALYTICS_PROPERTY_ID'),
        'credentials' => env('GOOGLE_ANALYTICS_CREDENTIALS'),
    ],

];
