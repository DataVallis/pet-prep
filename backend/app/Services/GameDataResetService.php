<?php

namespace App\Services;

use App\Models\User;
use App\Services\Media\PetMediaService;
use App\Services\Validation\Phase2InterestService;
use Illuminate\Contracts\Queue\ClearableQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * One-off production reset before the beta (David 2026-10-08 13:50): delete all
 * game data — families, parents, children, pets and everything that hangs off
 * them, payments ledger, AI spend / AI Lab rows, queues, sessions, cache and
 * the stored pet media files — and KEEP the superadmin accounts (Filament) and
 * the breed reference data (incl. admin edits and their history).
 *
 * Every table of the schema must be classified in KEEP, PARTIAL or DELETE.
 * An unclassified table (a migration added after this class) blocks the
 * execution — `unclassifiedTables()` — so a new table is never silently kept
 * or silently wiped. The Pest test enumerates the schema too.
 *
 * Deletion is a single transaction of plain query-builder DELETEs (no model
 * events — the Pet `deleted` hook would queue one media job per pet) in
 * foreign-key-safe order (DELETE_ORDER: referencing tables first). TRUNCATE is
 * not used: `users` and `personal_access_tokens` are only partly deleted, and
 * `users.pairing_pet_id → pets` would make TRUNCATE pets CASCADE into users.
 * Sequences are NOT reset (old ids in a stale app cache or signed media URL can
 * never point at a new row's data). Files on the pet_media disk go after the
 * commit, then the queues and the cache are cleared. Idempotent: a second run
 * deletes nothing.
 *
 * Kept tables reference users only with ON DELETE SET NULL
 * (`breed_stage_param_changes.user_id`, `breed_stage_params.updated_by`,
 * `app_settings.updated_by`, `app_setting_changes.user_id`):
 * edits by a non-admin user stay, only the author is nulled (reported in the plan).
 */
class GameDataResetService
{
    /** Reference / framework tables kept untouched. */
    public const KEEP = [
        'migrations',
        // M2-01d certificate number counters: numbers are never reused (like sequences).
        'challenge_certificate_numbers',
        // M6-W01: the »Želje« catalogue (seeded by its migration — reference data).
        'shop_items',
        'breed_configs',
        'breed_stage_params',
        'breed_stage_param_changes',
        // M5-R06-09 product switches + their audit (FKs to users are SET NULL;
        // test parent ids of deleted users simply match nobody any more).
        'app_settings',
        'app_setting_changes',
        // M5-R09b breed facts: PetPrep content (imported from git, approved in the
        // admin); approved_by → users is SET NULL.
        'breed_facts',
        // System health (David 2026-10-19): the production error log is not game
        // data. KEEP, not DELETE: ErrorRecorder writes it over its own DB
        // connection, so deleting it inside the reset transaction (row locks)
        // could deadlock against an error reported during the reset.
        // resolved_by → users is SET NULL.
        'system_errors',
        'system_error_hours',
        // M5-05 mobile app error reports: operational log like system_errors,
        // linked to no user (role only); expires after 30 days by itself.
        'app_error_fingerprints',
        'app_error_reports',
        'app_error_hours',
        // M6-S03 partner inquiries from petprep.si: business leads, not game data (no
        // user/family FK; pruned after 12 months by its own command).
        'partner_inquiries',
        // M6-S09 website shop: real purchases paid through Stripe — never game data. The
        // credits a family got from a voucher are deleted above (with the family); the
        // voucher keeps its own status (family_id → SET NULL with the family).
        'shop_products',
        'shop_orders',
        'gift_vouchers',
        'stripe_events',
        'outbound_emails',
        'shop_audit_logs',
        // M6-S09 every e-mail left on petprep.si (replaced summary_leads, M6-S05): website contacts
        // with consent, not game data (no user/family FK; deleted only when the person asks). The
        // app's own `app_phase2` signups go with their accounts (execute(), VALIDATION_PLAN §4.4).
        'email_contacts',
        'email_signups',
        // M6-S19: what Klaviyo holds. The next sync deletes the profiles of wiped app parents there.
        'klaviyo_profiles',
        'klaviyo_objects',
        // M6-S06 anonymous breed-quiz counters from petprep.si: website statistics, not game data.
        'breed_quiz_stats',
        // M5-11 admin MCP server: superadmin tokens (superadmins are kept) and the MCP audit
        // log (user_id → users SET NULL) — admin data, not game data; pruned after 90 days.
        'admin_mcp_tokens',
        'admin_mcp_calls',
    ];

    /** Tables where only some rows go (see keptQuery()). */
    public const PARTIAL = [
        'users',                  // superadmins stay (Filament)
        'personal_access_tokens', // tokens of the kept superadmins stay
    ];

    /**
     * Deleted completely, in this order (referencing tables before the tables
     * they reference). `users` / `personal_access_tokens` (PARTIAL) are deleted
     * at their place in this order too.
     */
    public const DELETE_ORDER = [
        // push (tickets → notifications / devices → tokens, users, pets)
        // M6-S20 service e-mails to parents (→ outbound_emails, pets, users)
        'lifecycle_emails',
        'push_tickets',
        'push_notifications',
        'device_push_tokens',
        // payments (M6-U01: purchase intents → credits, pets, users, families)
        'challenge_purchase_intents',
        'challenge_credits',
        // M6-P01 »Moj pravi ljubljenček« (checks / entries → tasks / reminders → real_pets →
        // families, users, pets)
        // M6-P05: the family's store subscription state (→ families).
        'real_pet_subscriptions',
        // M6-A05: call minutes and calls (→ families)
        'real_pet_call_grants',
        'real_pet_calls',
        // M6-A01 AI assistant (messages → real_pets, users; usage → families; consents → users)
        'real_pet_assistant_messages',
        'real_pet_assistant_usage',
        'real_pet_assistant_consents',
        'real_pet_task_checks',
        'real_pet_entries',
        'real_pet_tasks',
        'real_pet_reminders',
        'real_pets',
        // M6-V01 recovery after an illness (doses / lessons → recoveries → pets, users)
        'pet_recovery_doses',
        'pet_recovery_lessons',
        'pet_recoveries',
        // M6-W01 / W02 »Želje« (treats → items → credits → purchase_events)
        'pet_treat_events',
        'pet_items',
        'wish_credits',
        // Chapters (CHAPTERS_SPEC): chapter purchases (→ purchase_events, pets, families).
        'chapter_credits',
        'pet_wishes',
        'purchase_events',
        // AI spend + AI Lab (ledger → lab results → lab runs)
        'ai_spend_ledger',
        // M6-W03 item content (→ pets, pet_looks; the ledger above references item_media). The
        // catalogue pictures go too (their files are on the emptied media disk) — media:item-media
        // makes them again.
        'item_media_notices',
        // David 2026-11-04: checks of item files (→ item_media).
        'item_media_quality_checks',
        // David 2026-12-24: later rounds of given-up item content (→ item_media).
        'item_media_heal_rounds',
        'item_media',
        // M5-T15: budget warning dedupe (the ledger restarts, so do its warnings)
        // and the Filament database notifications (superadmin bell, no game data kept)
        'ai_budget_alerts',
        'notifications',
        'media_lab_results',
        'media_lab_runs',
        // M5-R09b: reads / automatic sheets of breed facts (→ users, pets, breed_facts)
        'breed_fact_reads',
        'breed_fact_shows',
        // everything that hangs off a pet
        // M2-01d certificates / reports (→ pets, users, families)
        'challenge_certificates',
        'activities_log',
        'pet_care_sessions',
        'pet_caretakers',
        'pet_contracts',
        'pet_daily_routines',
        'pet_daily_steps',
        // M5-T12: walks a parent logged (→ pets, users)
        'parent_walk_entries',
        'pet_daily_walks',
        'pet_hygiene_events',
        'pet_media_history',
        // Clip quality check (2026-10-23): one row per checked clip generation (→ pet_media)
        'pet_media_quality_checks',
        // School smooth playback (2026-10-28): ffmpeg-derived school clips (→ pet_media)
        'pet_media_derivatives',
        'pet_media',
        'pet_play_events',
        // M6-N03 holidays with a sitter (→ pets, users)
        'pet_holidays',
        // M6-C05 vet check-ups of chapter 2 (→ pets, users)
        'pet_vet_checkups',
        // M6-N02 surprise situations (→ pets, users)
        'pet_situations',
        'pet_status_periods',
        'pet_training_sessions',
        'pet_training_skills',
        'child_login_pins',
        // David 2026-11-24: quiet hours change log (→ pets, users, families)
        'quiet_hours_changes',
        'pets',
        // M4-10 shared look pool of free pets (after pets / pet_media, which reference it)
        'pet_looks',
        // VALIDATION_PLAN §4.1 / §4.4 (H6 / H7, → users, families). The e-mail store is KEEP, but
        // execute() first removes each parent's own `app_phase2` signup (QA #1480 M1).
        'parent_dashboard_opens',
        'phase2_interests',
        // family model
        'family_invites',
        'family_user',
        'quiet_hours',
        // auth, framework
        // M2-10c Google / Apple identities: all of them go (superadmins cannot
        // use social sign-in, so a kept admin loses nothing it can use).
        'user_social_accounts',
        // M2-10b one-time e-mail codes (→ users)
        'auth_codes',
        'personal_access_tokens',
        'sessions',
        'password_reset_tokens',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'users',
        'families',
    ];

    /** Queues the workers listen to (compose.production.yaml). */
    public const QUEUES = ['default', 'broadcasts', 'notifications'];

    public function __construct(private readonly PetMediaService $media) {}

    /** Every table name in the current schema. @return list<string> */
    public function schemaTables(): array
    {
        return array_values(array_map(
            fn ($row): string => (string) $row->tablename,
            DB::select('select tablename from pg_tables where schemaname = current_schema() order by tablename'),
        ));
    }

    /** Tables present in the schema but in none of the lists. @return list<string> */
    public function unclassifiedTables(): array
    {
        $known = array_merge(self::KEEP, self::PARTIAL, self::DELETE_ORDER);

        return array_values(array_diff($this->schemaTables(), $known));
    }

    /** Ids of the users that stay (superadmins). @return list<int> */
    public function keptUserIds(): array
    {
        return User::query()->where('is_superadmin', true)->orderBy('id')->pluck('id')
            ->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * What a run would do. Never prints personal data: counts and admin ids only.
     *
     * @return array{
     *     delete: array<string, int>,
     *     keep: array<string, int>,
     *     admin_ids: list<int>,
     *     orphaned_breed_edits: int,
     *     media: array{files: int, bytes: int},
     *     media_root: string,
     *     media_root_problem: ?string,
     *     unclassified: list<string>
     * }
     */
    public function plan(): array
    {
        $tables = $this->schemaTables();
        $adminIds = $this->keptUserIds();

        $delete = [];
        foreach (self::DELETE_ORDER as $table) {
            if (in_array($table, $tables, true)) {
                $delete[$table] = $this->deletableQuery($table, $adminIds)->count();
            }
        }

        $keep = [];
        foreach (array_merge(self::KEEP, self::PARTIAL) as $table) {
            if (in_array($table, $tables, true)) {
                $keep[$table] = DB::table($table)->count() - ($delete[$table] ?? 0);
            }
        }

        return [
            'delete' => $delete,
            'keep' => $keep,
            'admin_ids' => $adminIds,
            'orphaned_breed_edits' => $this->orphanedBreedEdits($adminIds),
            'media' => $this->mediaUsage(),
            'media_root' => $this->mediaRoot(),
            'media_root_problem' => $this->mediaRootProblem(),
            'unclassified' => array_values(array_diff($tables, array_merge(self::KEEP, self::PARTIAL, self::DELETE_ORDER))),
        ];
    }

    /**
     * Delete everything (one transaction), then the media files, the queues and
     * the cache. The caller has checked the guards (flags, backup, confirmation).
     *
     * Everything after the commit (media files, queues, cache) never throws:
     * a failure there is returned in `post_commit_errors` — the DB is already
     * reset and a rerun (idempotent) finishes the cleanup.
     *
     * @return array{deleted: array<string, int>, admin_ids: list<int>, media: array{files: int, bytes: int}, queues_cleared: int, cache_cleared: bool, post_commit_errors: list<string>}
     *
     * @throws \RuntimeException before anything is deleted: unclassified tables,
     *                           unexpected media root, no superadmin to keep
     * @throws Throwable a failing DELETE — the transaction is rolled back
     */
    public function execute(): array
    {
        $unclassified = $this->unclassifiedTables();
        if ($unclassified !== []) {
            throw new \RuntimeException('Unclassified tables: '.implode(', ', $unclassified).' — classify them in GameDataResetService first.');
        }

        $rootProblem = $this->mediaRootProblem();
        if ($rootProblem !== null) {
            throw new \RuntimeException($rootProblem);
        }

        $deleted = DB::transaction(function (): array {
            // Read inside the transaction: admins are locked so a concurrent
            // Filament edit cannot flip the flag between the read and the deletes.
            $adminIds = User::query()->where('is_superadmin', true)->orderBy('id')->lockForUpdate()->pluck('id')
                ->map(fn ($id): int => (int) $id)->all();
            if ($adminIds === []) {
                throw new \RuntimeException('No superadmin account found — refusing (Filament would be locked out).');
            }

            // Kept users must not hang off a deleted row: users.parent_id
            // CASCADEs (an admin whose parent_id points at a deleted parent
            // would be deleted with them); pairing_pet_id is SET NULL anyway.
            // The legacy pairing PIN of a kept admin is game data too.
            DB::table('users')->whereIn('id', $adminIds)->update([
                'parent_id' => null, 'pairing_pet_id' => null, 'pairing_pin' => null, 'pin_expires_at' => null,
            ]);

            // VALIDATION_PLAN §4.4 (QA #1480 M1): the e-mail store is KEEP, but the »Obvestite me«
            // signups left in the app belong to the accounts deleted here — remove each parent's own
            // `app_phase2` signup (and a contact left empty) before phase2_interests goes.
            app(Phase2InterestService::class)->forgetEmailsOf(
                DB::table('phase2_interests')->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all()
            );

            $counts = [];
            foreach (self::DELETE_ORDER as $table) {
                $counts[$table] = $this->deletableQuery($table, $adminIds)->delete();
            }

            return $counts;
        });

        // ---- committed: from here on nothing may throw (see the docblock) ----
        $errors = [];
        $media = ['files' => 0, 'bytes' => 0];
        try {
            $media = $this->deleteAllMediaFiles();
        } catch (Throwable $e) {
            $errors[] = 'media files: '.$e->getMessage();
        }
        $queues = 0;
        try {
            $queues = $this->clearQueues();
        } catch (Throwable $e) {
            $errors[] = 'queues: '.$e->getMessage();
        }
        $cache = $this->clearCache();
        if (! $cache) {
            $errors[] = 'cache: cache:clear failed';
        }

        Log::warning('Game data reset executed', [
            'deleted' => $deleted,
            'kept_admins' => count($this->keptUserIds()),
            'media_files' => $media['files'],
            'post_commit_errors' => $errors,
            'at' => now()->utc()->toIso8601String(),
        ]);

        return [
            'deleted' => $deleted,
            'admin_ids' => $this->keptUserIds(),
            'media' => $media,
            'queues_cleared' => $queues,
            'cache_cleared' => $cache,
            'post_commit_errors' => $errors,
        ];
    }

    /**
     * Rows of $table that a run deletes.
     *
     * @param  list<int>  $adminIds
     */
    private function deletableQuery(string $table, array $adminIds): Builder
    {
        $query = DB::table($table);

        return match ($table) {
            'users' => $query->whereNotIn('id', $adminIds === [] ? [0] : $adminIds),
            // Tokens of kept admins stay; everything else (other users, other
            // tokenable types) goes.
            'personal_access_tokens' => $query->where(fn (Builder $q) => $q
                ->where('tokenable_type', '!=', User::class)
                ->orWhereNotIn('tokenable_id', $adminIds === [] ? [0] : $adminIds)),
            default => $query,
        };
    }

    /**
     * Kept breed rows whose author (ON DELETE SET NULL) is a user that goes.
     *
     * @param  list<int>  $adminIds
     */
    private function orphanedBreedEdits(array $adminIds): int
    {
        $ids = $adminIds === [] ? [0] : $adminIds;

        return DB::table('breed_stage_param_changes')->whereNotNull('user_id')->whereNotIn('user_id', $ids)->count()
            + DB::table('breed_stage_params')->whereNotNull('updated_by')->whereNotIn('updated_by', $ids)->count();
    }

    /** Absolute root of the pet media disk (what the wrapper archives). */
    public function mediaRoot(): string
    {
        return rtrim($this->media->disk()->path(''), '/');
    }

    /**
     * Why the media disk must not be emptied, or null. The wrapper script
     * archives storage/app/pet-media from the app container — the reset may
     * only delete files from exactly that directory on a local disk.
     */
    public function mediaRootProblem(): ?string
    {
        $disk = (string) config('media.storage.disk', 'pet_media');
        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return "Media disk '{$disk}' is not a local disk — the wrapper's archive would not contain its files; refusing.";
        }

        $expected = rtrim((string) (config('media.storage.reset_expected_root') ?: storage_path('app/pet-media')), '/');
        $actual = $this->mediaRoot();
        if ($actual !== $expected) {
            return "Media disk root is {$actual}, expected {$expected} (the directory the wrapper archives); refusing.";
        }

        return null;
    }

    /** @return array{files: int, bytes: int} */
    public function mediaUsage(): array
    {
        $disk = $this->media->disk();
        $files = 0;
        $bytes = 0;
        foreach ($disk->allFiles() as $path) {
            if ($this->isKeptFile($path)) {
                continue;
            }
            $files++;
            $bytes += (int) $disk->size($path);
        }

        return ['files' => $files, 'bytes' => $bytes];
    }

    /**
     * Empty the pet_media disk (one directory per pet + pet_media_history
     * files inside them). The disk root stays — Caddy mounts it read-only.
     *
     * @return array{files: int, bytes: int}
     */
    private function deleteAllMediaFiles(): array
    {
        $usage = $this->mediaUsage();
        $disk = $this->media->disk();

        foreach ($disk->directories() as $directory) {
            $disk->deleteDirectory($directory);
        }
        foreach ($disk->files() as $path) {
            if (! $this->isKeptFile($path)) {
                $disk->delete($path);
            }
        }

        // M2-01d: the certificate PDFs (one directory per pet) go with the rows.
        $certificates = Storage::disk(ChallengeCertificateService::DISK);
        foreach ($certificates->directories() as $directory) {
            $certificates->deleteDirectory($directory);
        }

        return $usage;
    }

    private function isKeptFile(string $path): bool
    {
        return basename($path) === '.gitignore';
    }

    /** Pending jobs on the worker queues (redis in production). */
    private function clearQueues(): int
    {
        $connection = Queue::connection();
        if (! $connection instanceof ClearableQueue) {
            return 0; // sync / null; the database queue's `jobs` table is already empty
        }

        $cleared = 0;
        foreach (self::QUEUES as $name) {
            try {
                $cleared += $connection->clear($name);
            } catch (Throwable $e) {
                Log::warning('Game data reset: could not clear queue', ['queue' => $name, 'error' => $e->getMessage()]);
            }
        }

        return $cleared;
    }

    /** Rate limiters, throttles, cached flags of deleted users. */
    private function clearCache(): bool
    {
        try {
            return Artisan::call('cache:clear') === 0;
        } catch (Throwable $e) {
            Log::warning('Game data reset: cache:clear failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
