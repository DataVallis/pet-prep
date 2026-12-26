<?php

namespace App\Services;

use App\Enums\FamilyRole;
use App\Enums\MediaDisplay;
use App\Enums\Species;
use App\Exceptions\AccountDeletionException;
use App\Models\ChallengeCertificate;
use App\Models\DevicePushToken;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\ParentDashboardOpen;
use App\Models\Pet;
use App\Models\PetMedia;
use App\Models\QuietHours;
use App\Models\QuietHoursChange;
use App\Models\User;
use App\Models\UserSocialAccount;
use App\Services\Media\PetGrowthService;
use App\Services\Media\PetMediaService;
use App\Services\RealPet\Assistant\AssistantService;
use App\Services\RealPet\CallMinutesService;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetService;
use App\Services\Validation\Phase2InterestService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Data export of a family (M2-08, GDPR art. 15 access / art. 20 portability).
 *
 * Everything the family put into PetPrep or PetPrep derived from it, as one
 * JSON document: parents (name, e-mail, timezone, terms acceptance, sign-in
 * methods incl. linked Google / Apple identities — M2-10c; the acquisition answer, dashboard opens
 * and the Phase-2 interest with its »Obvestite me« e-mail — VALIDATION_PLAN §4), children
 * (nickname, birth year), quiet hours + their change log (David 2026-11-24), invites, pets (state, appearance traits,
 * caretakers, contracts INCLUDING the child's signature — the family's own
 * drawing, SVG path data or base64 PNG), the full history (activities, steps,
 * walks, routines, pause / illness periods, hygiene events), scores (Care
 * Score + traffic light per child and pet), the finished challenges with
 * their certificate PDFs (M2-01d), the real pets of »Moj pravi ljubljenček« (M6-P02: profile,
 * tasks + ticks, reminders, weight / walk / health log) and signed, expiring URLs of the stored AI
 * images / videos (no binaries).
 *
 * Never exported: provider user ids (`sub`), password hashes, remember tokens, API tokens (only a device
 * count), Expo push tokens (only platform / app version / dates), PIN hashes / legacy pairing PINs, invite codes, RevenueCat ids, fal
 * request ids / source URLs / prompts and seeds, cost data.
 *
 * Synchronous; above `privacy.export_max_rows` history rows → 413
 * `export_too_large` (asynchronous export is a follow-up). GET only looks up —
 * it never creates a family.
 */
class AccountExportService
{
    public const FORMAT = 'petprep.family-export';

    public const VERSION = 1;

    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyDashboardService $dashboard,
        private readonly PetMediaService $media,
        private readonly PetGrowthService $growth,
        private readonly ChallengeCertificateService $certificates,
    ) {}

    /**
     * The export's explanation. M5-R06-06: it names the animals — "dogs" while
     * the family has only dogs (unchanged), "pets" once a cat is among them.
     */
    private function about(?Family $family): string
    {
        $hasCat = $family !== null
            && Pet::where('family_id', $family->id)->where('species', Species::Cat->value)->exists();

        return __($hasCat ? 'account.export.about_pets' : 'account.export.about');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AccountDeletionException export_too_large (413)
     */
    public function exportFor(User $parent): array
    {
        $family = $this->families->familyOf($parent);
        $generatedAt = now()->utc();

        $base = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'generated_at' => $generatedAt->toIso8601String(),
            'requested_by' => ['id' => $parent->id],
            // M1-18: in the request language (lang/<locale>/account.php).
            'about' => $this->about($family),
        ];

        if ($family === null) {
            return $base + [
                'family' => null,
                'parents' => [$this->parentRow($parent, $this->deviceCounts([$parent->id]), $this->pushDevices([$parent->id]))],
                'children' => [],
                'quiet_hours' => null,
                'quiet_hours_changes' => [],
                'invites' => [],
                'pets' => [],
                'real_pets' => [],
                'real_pet_subscription' => null,
                'real_pet_assistant' => app(AssistantService::class)->exportFor(null, [$parent->id]),
                'real_pet_calls' => null,
                'wish_purchases' => [],
                'breed_facts' => $this->breedFacts([$parent->id], []),
                'scores' => ['children' => [], 'pets' => []],
            ];
        }

        $members = FamilyMember::where('family_id', $family->id)->get(['user_id', 'role']);
        $parentIds = $members->filter(fn (FamilyMember $m) => $m->role === FamilyRole::Parent)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $childIds = $members->filter(fn (FamilyMember $m) => $m->role === FamilyRole::Child)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $petIds = Pet::where('family_id', $family->id)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertSize($petIds, $parentIds, app(RealPetService::class)->exportRowCount($family) + app(AssistantService::class)->exportRowCount($family));

        $devices = $this->deviceCounts(array_merge($parentIds, $childIds));
        $push = $this->pushDevices(array_merge($parentIds, $childIds));
        $users = User::whereIn('id', array_merge($parentIds, $childIds))->orderBy('id')->get();

        return $base + [
            'family' => [
                'id' => $family->id,
                'timezone' => $family->timezone,
                'created_at' => $family->created_at?->utc()->toIso8601String(),
            ],
            'parents' => $users->whereIn('id', $parentIds)->map(fn (User $u) => $this->parentRow($u, $devices, $push))->values()->all(),
            'children' => $users->whereIn('id', $childIds)->map(fn (User $u) => [
                'id' => $u->id,
                'nickname' => $u->name,
                'birth_year' => $u->birth_year,
                // M5-T12: the parent's accessibility switch (no reason is ever stored).
                'adapted_mode' => (bool) $u->adapted_mode,
                // M5-T11: »Prikaz: Video / Slika« (display preference).
                'media_display' => ($u->media_display ?? MediaDisplay::Video)->value,
                // M5-T17: »Lažje kretnje« (hold instead of swipe; input preference).
                'easy_gestures' => (bool) $u->easy_gestures,
                // GAMES_SPEC phase 1: »Zvoki in vibracija v igrah« (presentation preference).
                'game_feedback' => (bool) $u->game_feedback,
                // David 2026-11-16: 12 / 24 h clock choice (auto = follow the phone).
                'time_format' => $u->timeFormat()->value,
                // PIN-only profile (M2-02) vs. a legacy child account with e-mail.
                'login' => $u->password === null ? 'pin' : 'email',
                'email' => $u->email,
                'devices' => (int) ($devices[$u->id] ?? 0),
                'push_devices' => $push[$u->id] ?? [],
                'created_at' => $this->iso($u->created_at),
            ])->values()->all(),
            'quiet_hours' => $this->quietHours($family),
            // David 2026-11-24: every parent save that changed the family's or a pet's quiet hours.
            'quiet_hours_changes' => $this->quietHoursChanges($family),
            'invites' => DB::table('family_invites')->where('family_id', $family->id)->orderBy('id')
                ->get(['created_by', 'expires_at', 'used_at', 'used_by', 'created_at'])
                ->map(fn ($r) => [
                    'created_by' => $r->created_by,
                    'created_at' => $this->iso($r->created_at),
                    'expires_at' => $this->iso($r->expires_at),
                    'used_at' => $this->iso($r->used_at),
                    'used_by' => $r->used_by,
                ])->all(),
            'pets' => $this->pets($petIds),
            // M6-P02 »Moj pravi ljubljenček«: the family's real pets with tasks, ticks, reminders and log.
            'real_pets' => app(RealPetService::class)->exportFor($family),
            // M6-P05: the family's »Moj pravi ljubljenček« subscription state (null = none).
            'real_pet_subscription' => app(RealPetAccess::class)->exportPayload($family),
            // M6-A01: the AI assistant's chats and the parents' consents.
            'real_pet_assistant' => app(AssistantService::class)->exportFor($family, $parentIds),
            // M6-A05: call minutes given or bought, and the length of every call.
            'real_pet_calls' => app(CallMinutesService::class)->exportFor($family),
            // M6-W02 »Želje«: the family's item purchases (store product, when, which pet).
            'wish_purchases' => DB::table('wish_credits')->where('family_id', $family->id)->orderBy('purchased_at')->orderBy('id')
                ->get(['product_id', 'item_key', 'store', 'purchased_at', 'pet_id', 'assigned_at', 'revoked_at'])
                ->map(fn ($r) => [
                    'product_id' => $r->product_id,
                    'item_key' => $r->item_key,
                    'store' => $r->store,
                    'purchased_at' => $this->iso($r->purchased_at),
                    'pet_id' => $r->pet_id,
                    'assigned_at' => $this->iso($r->assigned_at),
                    'revoked_at' => $this->iso($r->revoked_at),
                ])->all(),
            // Chapters (CHAPTERS_SPEC): the family's chapter purchases (store product, when, which pet).
            'chapter_purchases' => DB::table('chapter_credits')->where('family_id', $family->id)->orderBy('purchased_at')->orderBy('id')
                ->get(['product_id', 'chapter', 'store', 'purchased_at', 'pet_id', 'assigned_at', 'revoked_at'])
                ->map(fn ($r) => [
                    'product_id' => $r->product_id,
                    'chapter' => (int) $r->chapter,
                    'store' => $r->store,
                    'purchased_at' => $this->iso($r->purchased_at),
                    'pet_id' => $r->pet_id,
                    'assigned_at' => $this->iso($r->assigned_at),
                    'revoked_at' => $this->iso($r->revoked_at),
                ])->all(),
            // M5-R09b: which breed facts each member read; the child's automatic sheets.
            'breed_facts' => $this->breedFacts(array_merge($parentIds, $childIds), $petIds),
            'scores' => $this->scores($family, $parent),
        ];
    }

    /**
     * @param  list<int>  $petIds
     * @param  list<int>  $parentIds
     *
     * @throws AccountDeletionException
     */
    private function assertSize(array $petIds, array $parentIds = [], int $extraRows = 0): void
    {
        // H6: dashboard opens are rows too (≤ 48 a day per parent, kept 400 days).
        // M6-P02: + the real pets' log entries and task ticks ($extraRows).
        $rows = $extraRows + ($parentIds === [] ? 0 : ParentDashboardOpen::whereIn('user_id', $parentIds)->count());
        if ($petIds === []) {
            $this->assertRows($rows);

            return;
        }

        foreach (['activities_log', 'pet_daily_steps', 'parent_walk_entries', 'pet_daily_walks', 'pet_daily_routines', 'pet_status_periods', 'pet_hygiene_events', 'pet_training_sessions', 'pet_care_sessions', 'pet_wishes', 'pet_treat_events', 'pet_recoveries', 'pet_situations', 'pet_holidays', 'pet_vet_checkups'] as $table) {
            $rows += DB::table($table)->whereIn('pet_id', $petIds)->count();
        }
        // M5-R05: free plays are exported as daily counts — only invitations are rows.
        $rows += DB::table('pet_play_events')->whereIn('pet_id', $petIds)->where('source', 'invitation')->count();

        $this->assertRows($rows);
    }

    /**
     * @throws AccountDeletionException
     */
    private function assertRows(int $rows): void
    {
        if ($rows > (int) config('privacy.export_max_rows', 50000)) {
            throw new AccountDeletionException('export_too_large', 'The export is too large to build right now. Please contact support.', 413);
        }
    }

    /**
     * @param  array<int, int>  $devices
     * @param  array<int, list<array<string, mixed>>>  $push
     * @return array<string, mixed>
     */
    private function parentRow(User $u, array $devices, array $push = []): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'timezone' => $u->timezone,
            // David 2026-11-16: 12 / 24 h clock choice (auto = follow the phone).
            'time_format' => $u->timeFormat()->value,
            'terms_accepted_at' => $this->iso($u->terms_accepted_at),
            // M2-10c: how this parent signs in — e-mail + password and / or the
            // linked Google / Apple identities (provider, e-mail the provider
            // reported, link date; never the provider's user id).
            'password_login' => $u->hasPassword(),
            'linked_providers' => UserSocialAccount::where('user_id', $u->id)->orderBy('id')->get()
                ->map(fn (UserSocialAccount $a) => [
                    'provider' => $a->provider->value,
                    'email' => $a->email,
                    'linked_at' => $this->iso($a->created_at),
                ])->values()->all(),
            'devices' => (int) ($devices[$u->id] ?? 0),
            'push_devices' => $push[$u->id] ?? [],
            'created_at' => $this->iso($u->created_at),
            // VALIDATION_PLAN §4.1 (David 2026-11-21): »Kje ste izvedeli za PetPrep?« (null = not answered).
            'acquisition' => $u->acquisition_source === null ? null : [
                'source' => $u->acquisition_source,
                'detail' => $u->acquisition_detail,
                'recorded_at' => $this->iso($u->acquisition_recorded_at),
            ],
            // M6-S19: consent to news by e-mail given in the app (null = none).
            'news_consent_at' => $this->iso($u->news_consent_at),
            // H6: when this parent opened the dashboard (≤ 1 per 30 min, kept 400 days).
            'dashboard_opens' => ParentDashboardOpen::where('user_id', $u->id)->orderBy('opened_at')->orderBy('id')
                ->get(['opened_at', 'trigger'])
                ->map(fn (ParentDashboardOpen $o) => [
                    'opened_at' => $this->iso($o->opened_at),
                    'trigger' => $o->trigger?->value,
                ])->values()->all(),
            // H7: the »Dobili smo pravo žival« answer, incl. the e-mail left for »Obvestite me«.
            'phase2_interest' => app(Phase2InterestService::class)->exportFor($u),
        ];
    }

    /**
     * Push devices per user (M3-02) — without the Expo token itself.
     *
     * @param  list<int>  $userIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function pushDevices(array $userIds): array
    {
        return DevicePushToken::whereIn('user_id', $userIds)->orderBy('id')->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->map(fn (DevicePushToken $d) => [
                'platform' => $d->platform->value,
                'app_version' => $d->app_version,
                'locale' => $d->locale,
                // David 2026-11-16: the phone's own 12 h clock setting (null = never sent).
                'hour12' => $d->hour12,
                'enabled' => $d->disabled_at === null,
                'last_seen_at' => $this->iso($d->last_seen_at),
                'created_at' => $this->iso($d->created_at),
            ])->values()->all())
            ->all();
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, int>
     */
    private function deviceCounts(array $userIds): array
    {
        return PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $userIds)
            ->selectRaw('tokenable_id, count(*) as n')
            ->groupBy('tokenable_id')
            ->pluck('n', 'tokenable_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function quietHours(Family $family): ?array
    {
        $q = DB::table('quiet_hours')->where('family_id', $family->id)->first();

        return $q === null ? null : [
            'school_start' => $q->school_start,
            'school_end' => $q->school_end,
            'bedtime_start' => $q->bedtime_start,
            'bedtime_end' => $q->bedtime_end,
            'is_active' => (bool) $q->is_active,
            // David 2026-11-22: ISO weekdays 1 (Mon) … 7 (Sun) of the school window.
            'school_days' => QuietHours::normaliseSchoolDays($q->school_days ?? null),
            'updated_at' => $this->iso($q->updated_at),
        ];
    }

    /**
     * The quiet hours change log (David 2026-11-24), oldest first: who saved
     * (parent id), which schedule (family / pet), before → after (pet after
     * null = follows the family again), the app's User-Agent and features
     * header — the request data of the family's parents who saved (a parent
     * who deleted their account or left for another family shows as null).
     *
     * @return list<array<string, mixed>>
     */
    private function quietHoursChanges(Family $family): array
    {
        $this->assertRows(QuietHoursChange::where('family_id', $family->id)->count());
        $rows = QuietHoursChange::where('family_id', $family->id)->orderBy('created_at')->orderBy('id')->get();

        return $rows->map(fn (QuietHoursChange $c): array => [
            'created_at' => $this->iso($c->created_at),
            'scope' => $c->scope->value,
            'pet_id' => $c->pet_id,
            'by_user_id' => $c->user_id,
            // jsonb reorders keys — re-normalise so the export reads in the schedule's own order.
            'before' => $c->before === null ? null : QuietHours::normaliseValues($c->before),
            'after' => $c->after === null ? null : QuietHours::normaliseValues($c->after),
            'user_agent' => $c->user_agent,
            'client_features' => $c->client_features,
        ])->values()->all();
    }

    /**
     * M5-R09b: breed facts read per member (fact key + time) and the child's
     * automatic »Ali si vedel?« sheets per pet. The fact texts themselves are
     * PetPrep content, not family data.
     *
     * @param  list<int>  $userIds
     * @param  list<int>  $petIds
     * @return array{reads: list<array{user_id: int, fact_key: string, read_at: string|null}>, auto_shows: list<array{user_id: int, pet_id: int, program_week: int, local_date: string, shown_at: string|null}>}
     */
    private function breedFacts(array $userIds, array $petIds): array
    {
        $reads = DB::table('breed_fact_reads as r')->join('breed_facts as f', 'f.id', '=', 'r.breed_fact_id')
            ->whereIn('r.user_id', $userIds === [] ? [0] : $userIds)
            ->orderBy('r.user_id')->orderBy('r.read_at')->orderBy('r.id')
            ->get(['r.user_id', 'f.key', 'r.read_at']);
        $shows = DB::table('breed_fact_shows')->whereIn('pet_id', $petIds === [] ? [0] : $petIds)
            ->orderBy('pet_id')->orderBy('local_date')->orderBy('id')
            ->get(['user_id', 'pet_id', 'program_week', 'local_date', 'shown_at']);

        return [
            'reads' => $reads->map(fn ($r) => [
                'user_id' => (int) $r->user_id,
                'fact_key' => (string) $r->key,
                'read_at' => $this->iso($r->read_at),
            ])->values()->all(),
            'auto_shows' => $shows->map(fn ($r) => [
                'user_id' => (int) $r->user_id,
                'pet_id' => (int) $r->pet_id,
                'program_week' => (int) $r->program_week,
                'local_date' => substr((string) $r->local_date, 0, 10),
                'shown_at' => $this->iso($r->shown_at),
            ])->values()->all(),
        ];
    }

    /**
     * @param  list<int>  $petIds
     * @return list<array<string, mixed>>
     */
    private function pets(array $petIds): array
    {
        if ($petIds === []) {
            return [];
        }

        $pets = Pet::whereIn('id', $petIds)->orderBy('id')->with('media')->get();
        $byPet = fn (string $table, array $columns, string $order = 'id'): Collection => DB::table($table)
            ->whereIn('pet_id', $petIds)->orderBy($order)->orderBy('id')->get(array_merge(['pet_id'], $columns))->groupBy('pet_id');

        $caretakers = $byPet('pet_caretakers', ['user_id', 'requires_contract', 'created_at', 'ended_at']);
        $contracts = $byPet('pet_contracts', ['user_id', 'signature_format', 'signature', 'signed_at'], 'signed_at');
        $activities = $byPet('activities_log', ['actor_user_id', 'activity_type', 'value', 'created_at'], 'created_at');
        $steps = $byPet('pet_daily_steps', ['user_id', 'local_date', 'steps', 'unit', 'manual_minutes'], 'local_date');
        $parentWalks = $byPet('parent_walk_entries', ['child_user_id', 'parent_user_id', 'local_date', 'minutes', 'steps', 'created_at'], 'local_date');
        $walks = $byPet('pet_daily_walks', ['local_date', 'steps', 'goal', 'achieved', 'illness_started_at'], 'local_date');
        $routines = $byPet('pet_daily_routines', ['local_date', 'routine_type', 'slot', 'status', 'opens_at', 'due_at', 'done_at', 'actor_user_id'], 'local_date');
        $periods = $byPet('pet_status_periods', ['kind', 'started_at', 'ended_at'], 'started_at');
        $hygiene = $byPet('pet_hygiene_events', ['local_date', 'scheduled_at', 'status', 'cleaned_at', 'kind', 'due_at'], 'scheduled_at');
        // M5-R03 training: progress per command and every session (who, when, how well).
        $skills = $byPet('pet_training_skills', ['command', 'progress', 'last_practised_at', 'sessions_completed', 'learned_at']);
        $sessions = $byPet('pet_training_sessions', ['user_id', 'command', 'local_date', 'started_at', 'status', 'finished_at', 'taps', 'result', 'progress_gain'], 'started_at');
        // M5-R06-04 / 05: cat care sessions (wand play, grooming, litter change, scratching) — who, when, verdict.
        $careSessions = $byPet('pet_care_sessions', ['user_id', 'kind', 'local_date', 'started_at', 'status', 'finished_at', 'result'], 'started_at');
        // M6-W01 »Želje«: wishes (ids only), owned items and treats given.
        $wishes = $byPet('pet_wishes', ['child_user_id', 'item_key', 'design', 'status', 'decided_by_user_id', 'decided_at', 'created_at'], 'created_at');
        $items = $byPet('pet_items', ['item_key', 'kind', 'variant', 'design', 'quantity_total', 'quantity_left', 'acquired_at', 'revoked_at'], 'acquired_at');
        $treats = $byPet('pet_treat_events', ['child_user_id', 'given_at', 'local_date'], 'given_at');
        // M6-N03 holidays with a sitter: when, who prepared the care and how.
        $holidays = $byPet('pet_holidays', ['starts_on', 'ends_on', 'status', 'sitter', 'packed', 'prepared_by', 'prepared_at'], 'starts_on');
        // M6-C05 vet check-ups of chapter 2: who did it, what was packed, the answers and the stars.
        $vetCheckups = $byPet('pet_vet_checkups', ['chapter', 'visit', 'child_user_id', 'packed', 'answers', 'points', 'stars', 'completed_at'], 'completed_at');
        // M6-N02 surprise situations: which one, when, the picked option (its index in config/situations.php) and whether it was right.
        $situations = $byPet('pet_situations', ['user_id', 'situation_key', 'shown_at', 'answered_at', 'choice', 'correct'], 'shown_at');
        // M6-V01 recovery after an illness: the recovery, every lesson attempt summary and every dose (who gave it).
        $recoveries = $byPet('pet_recoveries', ['id', 'illness_started_at', 'cause', 'returned_at', 'days_from', 'days_to', 'task_status', 'rehab_status'], 'illness_started_at');
        $recoveryIds = $recoveries->flatten(1)->pluck('id')->all();
        $recoveryLessons = DB::table('pet_recovery_lessons')->whereIn('recovery_id', $recoveryIds)->orderBy('id')
            ->get(['recovery_id', 'user_id', 'attempts', 'last_attempt_at', 'passed_at'])->groupBy('recovery_id');
        $recoveryDoses = DB::table('pet_recovery_doses')->whereIn('recovery_id', $recoveryIds)->orderBy('slot')
            ->get(['recovery_id', 'slot', 'form', 'opens_at', 'closes_at', 'given_at', 'given_by', 'excused'])->groupBy('recovery_id');
        // M5-R05: invitations as rows (≤ 2 a day); free plays — unlimited — as one
        // count per day, child and kind, so play can never make the export too large.
        $plays = DB::table('pet_play_events')->whereIn('pet_id', $petIds)->where('source', 'invitation')
            ->orderBy('local_date')->orderBy('id')
            ->get(['pet_id', 'kind', 'source', 'local_date', 'scheduled_at', 'status', 'completed_by', 'completed_at'])->groupBy('pet_id');
        $freePlays = DB::table('pet_play_events')->whereIn('pet_id', $petIds)->where('source', 'free')
            ->selectRaw('pet_id, local_date, completed_by, kind, count(*) as n')
            ->groupBy('pet_id', 'local_date', 'completed_by', 'kind')
            ->orderBy('local_date')->orderBy('kind')
            ->get()->groupBy('pet_id');
        $expires = $this->media->urlExpiry();
        // M2-01d: finished challenges (certificate / report) per pet, with the printed names.
        $certificates = ChallengeCertificate::whereIn('pet_id', $petIds)->orderBy('id')->get()->groupBy('pet_id');

        return $pets->map(function (Pet $pet) use ($certificates, $caretakers, $contracts, $activities, $steps, $parentWalks, $walks, $routines, $periods, $hygiene, $skills, $sessions, $careSessions, $plays, $freePlays, $expires, $wishes, $items, $treats, $holidays, $vetCheckups, $situations, $recoveries, $recoveryLessons, $recoveryDoses): array {
            $dna = is_array($pet->pet_dna) ? $pet->pet_dna : [];
            $rows = fn (Collection $group) => $group->get($pet->id, collect());
            $album = $this->growth->albumFor($pet, $expires)->toArray()['growth'];

            return [
                'id' => $pet->id,
                'breed_type' => $pet->breed_type->value,
                'species' => $pet->speciesValue()->value,
                // M5-R08: the pet's name (null = none).
                'name' => $pet->name,
                // David 2026-11-09: the pet's effective IANA zone — its local_date values are in it.
                'timezone' => $pet->effectiveTimezone(),
                // True = the pet follows the family zone (no own zone set).
                'timezone_follows_family' => ! $pet->hasOwnTimezone(),
                // David 2026-11-16: the pet's own quiet hours (null = it follows the family's `quiet_hours`).
                'own_quiet_hours' => $pet->ownQuietHoursValues(),
                'quiet_hours_follow_family' => ! $pet->hasOwnQuietHours(),
                'created_at' => $this->iso($pet->created_at),
                'born_at' => $this->iso($pet->born_at),
                'is_active' => (bool) $pet->is_active,
                'is_game_over' => (bool) $pet->is_game_over,
                'is_hard_stopped' => (bool) $pet->is_hard_stopped,
                'illness_until' => $this->iso($pet->illness_until),
                'pet_state' => $pet->pet_state instanceof \BackedEnum ? $pet->pet_state->value : $pet->pet_state,
                'escalation_level' => (int) $pet->escalation_level,
                'certificate_eligible' => (bool) $pet->certificate_eligible,
                // M6-U01: when a purchase upgraded this free pet to the 12-week challenge (null = never).
                'challenge_started_at' => $this->iso($pet->challenge_started_at),
                // M6-U03: the parent kept the Care Score so far at that upgrade.
                'challenge_score_kept' => (bool) $pet->challenge_score_kept,
                // Chapters (CHAPTERS_SPEC): the current chapter, its start, a refund, the age freeze (O1).
                'chapter' => $pet->chapterNumber(),
                'chapter_started_at' => $this->iso($pet->chapter_started_at),
                'chapter_revoked_at' => $this->iso($pet->chapter_revoked_at),
                'age_frozen_at' => $this->iso($pet->ageFreezeAt()),
                // M6-C03: the child's open wish for the next chapter + the parent's reminder settings.
                'chapter_wish_at' => $this->iso($pet->chapter_wish_at),
                'chapter_wish_child_id' => $pet->chapter_wish_child_id !== null ? (int) $pet->chapter_wish_child_id : null,
                'chapter_reminder_next_at' => $this->iso($pet->chapter_reminder_next_at),
                'chapter_reminder_declines' => (int) $pet->chapter_reminder_declines,
                'chapter_reminders_off' => (bool) $pet->chapter_reminders_off,
                // M6-C08: the closing screen »Vajina zgodba« — the chosen path (`finished` = in the memories).
                'story_path' => $pet->story_path?->value,
                'story_path_at' => $this->iso($pet->story_path_at),
                'story_opened_at' => $this->iso($pet->story_opened_at),
                'metrics' => $pet->displayMetrics(),
                'daily_step_count' => (int) $pet->daily_step_count,
                // M5-R06-05: the Maine Coon's matted coat (null = not matted).
                'coat_matted_at' => $this->iso($pet->coat_matted_at),
                // Appearance traits only (never the fal prompt / seed / URL).
                'appearance' => $dna['traits'] ?? $dna['visual_traits'] ?? null,
                // child_id null + ended_at = a deleted child's history row (M2-08).
                'caretakers' => $rows($caretakers)->map(fn ($r) => [
                    'child_id' => $r->user_id === null ? null : (int) $r->user_id,
                    'requires_contract' => (bool) $r->requires_contract,
                    'since' => $this->iso($r->created_at),
                    'ended_at' => $this->iso($r->ended_at),
                ])->values()->all(),
                'contracts' => $rows($contracts)->map(fn ($r) => [
                    'child_id' => (int) $r->user_id,
                    'signed_at' => $this->iso($r->signed_at),
                    'signature_format' => $r->signature_format,
                    // The child's own drawing: SVG path data or base64 PNG.
                    'signature' => $r->signature,
                ])->values()->all(),
                'activities' => $rows($activities)->map(fn ($r) => [
                    'type' => $r->activity_type,
                    'value' => $r->value === null ? null : (int) $r->value,
                    // null = system row (escalation) or a deleted child.
                    'child_id' => $r->actor_user_id === null ? null : (int) $r->actor_user_id,
                    'at' => $this->iso($r->created_at),
                ])->values()->all(),
                'daily_steps' => $rows($steps)->map(fn ($r) => [
                    'child_id' => (int) $r->user_id,
                    'local_date' => $this->date($r->local_date),
                    'steps' => (int) $r->steps,
                    // M5-T12: steps | pushes (wheelchair pushes, adapted mode).
                    'unit' => (string) $r->unit,
                    // M5-T12: walk minutes a parent logged (part of `steps`).
                    'logged_minutes' => (int) $r->manual_minutes,
                ])->values()->all(),
                // M5-T12: walks a parent logged for a child in adapted mode.
                'parent_walks' => $rows($parentWalks)->map(fn ($r) => [
                    'child_id' => (int) $r->child_user_id,
                    'parent_id' => $r->parent_user_id === null ? null : (int) $r->parent_user_id,
                    'local_date' => $this->date($r->local_date),
                    'minutes' => (int) $r->minutes,
                    'steps' => (int) $r->steps,
                    'at' => $this->iso($r->created_at),
                ])->values()->all(),
                'daily_walks' => $rows($walks)->map(fn ($r) => [
                    'local_date' => $this->date($r->local_date),
                    'steps' => (int) $r->steps,
                    'goal' => (int) $r->goal,
                    'achieved' => (bool) $r->achieved,
                    'illness_started_at' => $this->iso($r->illness_started_at),
                ])->values()->all(),
                'daily_routines' => $rows($routines)->map(fn ($r) => [
                    'local_date' => $this->date($r->local_date),
                    'type' => $r->routine_type,
                    'slot' => (int) $r->slot,
                    'status' => $r->status,
                    'opens_at' => $this->iso($r->opens_at),
                    'due_at' => $this->iso($r->due_at),
                    'done_at' => $this->iso($r->done_at),
                    'child_id' => $r->actor_user_id === null ? null : (int) $r->actor_user_id,
                ])->values()->all(),
                'status_periods' => $rows($periods)->map(fn ($r) => [
                    'kind' => $r->kind,
                    'started_at' => $this->iso($r->started_at),
                    'ended_at' => $this->iso($r->ended_at),
                ])->values()->all(),
                'hygiene_events' => $rows($hygiene)->map(fn ($r) => [
                    'local_date' => $this->date($r->local_date),
                    'scheduled_at' => $this->iso($r->scheduled_at),
                    'status' => $r->status,
                    'cleaned_at' => $this->iso($r->cleaned_at),
                    // M5-R02 / M5-R06-05: poop | accident | chewing | litter_use | litter_accident | scratching.
                    'kind' => $r->kind,
                    // M5-R06-05: a litter use's scoop deadline (null for messes).
                    'due_at' => $this->iso($r->due_at),
                ])->values()->all(),
                'training_skills' => $rows($skills)->map(fn ($r) => [
                    'command' => $r->command,
                    'progress' => Pet::displayValue((float) $r->progress),
                    'last_practised_at' => $this->iso($r->last_practised_at),
                    'sessions_completed' => (int) $r->sessions_completed,
                    // School milestone (David 2026-11-28): when the command was learned (null = not yet).
                    'learned_at' => $this->iso($r->learned_at),
                ])->values()->all(),
                'training_sessions' => $rows($sessions)->map(fn ($r) => [
                    // null = a deleted child.
                    'child_id' => $r->user_id === null ? null : (int) $r->user_id,
                    'command' => $r->command,
                    'local_date' => $this->date($r->local_date),
                    'started_at' => $this->iso($r->started_at),
                    'status' => $r->status,
                    'finished_at' => $this->iso($r->finished_at),
                    'taps' => is_string($r->taps) ? json_decode($r->taps, true) : $r->taps,
                    'result' => is_string($r->result) ? json_decode($r->result, true) : $r->result,
                    'progress_gain' => $r->progress_gain === null ? null : round((float) $r->progress_gain, 2),
                ])->values()->all(),
                // M5-R06-04 / 05: the cat's care sessions (wand, grooming, litter change, scratching) with the verdict.
                'care_sessions' => $rows($careSessions)->map(fn ($r) => [
                    // null = a deleted child.
                    'child_id' => $r->user_id === null ? null : (int) $r->user_id,
                    'kind' => $r->kind,
                    'local_date' => $this->date($r->local_date),
                    'started_at' => $this->iso($r->started_at),
                    'status' => $r->status,
                    'finished_at' => $this->iso($r->finished_at),
                    'result' => is_string($r->result) ? json_decode($r->result, true) : $r->result,
                ])->values()->all(),
                // M5-R05: the dog's play invitations (who took them, when) …
                'play_invitations' => $rows($plays)->map(fn ($r) => [
                    'kind' => $r->kind,
                    'local_date' => $this->date($r->local_date),
                    'scheduled_at' => $this->iso($r->scheduled_at),
                    'status' => $r->status,
                    // null = not completed, or a deleted child.
                    'child_id' => $r->completed_by === null ? null : (int) $r->completed_by,
                    'completed_at' => $this->iso($r->completed_at),
                ])->values()->all(),
                // … and the child's own ball games / cuddles, counted per day.
                'free_plays_per_day' => $rows($freePlays)->map(fn ($r) => [
                    'local_date' => $this->date($r->local_date),
                    'kind' => $r->kind,
                    'child_id' => $r->completed_by === null ? null : (int) $r->completed_by,
                    'count' => (int) $r->n,
                ])->values()->all(),
                // Stored AI media as signed, expiring URLs (our copies, never fal's).
                'media' => $pet->media
                    ->filter(fn (PetMedia $slot) => $slot->isServable())
                    ->sortBy(fn (PetMedia $slot) => [$slot->kind, (string) $slot->state])
                    ->map(fn (PetMedia $slot) => [
                        'kind' => $slot->kind,
                        'state' => $slot->state,
                        'mime' => $slot->mime,
                        'bytes' => $slot->bytes,
                        'url' => $this->media->signedUrl($slot, $expires),
                        'expires_at' => $expires->toIso8601String(),
                    ])->values()->all(),
                // M5-R04 growth album: every stored reference image across life
                // stages (archived ones included), oldest first, signed URLs.
                'growth' => $album,
                'growth_expires_at' => $album === [] ? null : $expires->toIso8601String(),
                // M2-01d: how each child's 12-week challenge on this pet ended; the PDF as a signed URL.
                // M6-W01 »Želje«: the children's wishes, the items the pet owns, treats given.
                'wishes' => $rows($wishes)->map(fn ($r) => [
                    'child_id' => $r->child_user_id,
                    'item_key' => $r->item_key,
                    'design' => $r->design,
                    'status' => $r->status,
                    'decided_by' => $r->decided_by_user_id,
                    'decided_at' => $this->iso($r->decided_at),
                    'created_at' => $this->iso($r->created_at),
                ])->values()->all(),
                'items' => $rows($items)->map(fn ($r) => [
                    'item_key' => $r->item_key,
                    'kind' => $r->kind,
                    'variant' => $r->variant,
                    // M6-W03: the design (null for treats).
                    'design' => $r->design,
                    'quantity_total' => (int) $r->quantity_total,
                    'quantity_left' => (int) $r->quantity_left,
                    'acquired_at' => $this->iso($r->acquired_at),
                    'revoked_at' => $this->iso($r->revoked_at),
                ])->values()->all(),
                'treats_given' => $rows($treats)->map(fn ($r) => [
                    'child_id' => $r->child_user_id,
                    'given_at' => $this->iso($r->given_at),
                    'local_date' => $this->date($r->local_date),
                ])->values()->all(),
                'holidays' => $rows($holidays)->map(fn ($r) => [
                    'starts_on' => $this->date($r->starts_on),
                    'ends_on' => $this->date($r->ends_on),
                    'status' => $r->status,
                    'sitter' => $r->sitter,
                    'packed' => $r->packed === null ? null : json_decode($r->packed, true),
                    'prepared_by_child_id' => $r->prepared_by,
                    'prepared_at' => $this->iso($r->prepared_at),
                ])->values()->all(),
                'vet_checkups' => $rows($vetCheckups)->map(fn ($r) => [
                    'chapter' => (int) $r->chapter,
                    'visit' => (int) $r->visit,
                    'child_id' => $r->child_user_id,
                    'packed' => json_decode($r->packed, true),
                    'answers' => json_decode($r->answers, true),
                    'points' => (int) $r->points,
                    'stars' => (int) $r->stars,
                    'completed_at' => $this->iso($r->completed_at),
                ])->values()->all(),
                'situations' => $rows($situations)->map(fn ($r) => [
                    'child_id' => $r->user_id,
                    'situation' => $r->situation_key,
                    'shown_at' => $this->iso($r->shown_at),
                    'answered_at' => $this->iso($r->answered_at),
                    'choice' => $r->choice === null ? null : (int) $r->choice,
                    'correct' => $r->correct === null ? null : (bool) $r->correct,
                ])->values()->all(),
                'recoveries' => $rows($recoveries)->map(fn ($r) => [
                    'illness_started_at' => $this->iso($r->illness_started_at),
                    'cause' => $r->cause,
                    'returned_at' => $this->iso($r->returned_at),
                    'days_from' => $this->date($r->days_from),
                    'days_to' => $this->date($r->days_to),
                    'task_status' => $r->task_status,
                    'medicine_status' => $r->rehab_status,
                    'lessons' => $recoveryLessons->get($r->id, collect())->map(fn ($l) => [
                        'child_id' => $l->user_id,
                        'attempts' => (int) $l->attempts,
                        'last_attempt_at' => $this->iso($l->last_attempt_at),
                        'passed_at' => $this->iso($l->passed_at),
                    ])->values()->all(),
                    'doses' => $recoveryDoses->get($r->id, collect())->map(fn ($d) => [
                        'slot' => (int) $d->slot,
                        'form' => $d->form,
                        'opens_at' => $this->iso($d->opens_at),
                        'closes_at' => $this->iso($d->closes_at),
                        'given_at' => $this->iso($d->given_at),
                        'given_by' => $d->given_by,
                        'excused' => (bool) $d->excused,
                    ])->values()->all(),
                ])->values()->all(),
                'certificates' => $certificates->get($pet->id, collect())->map(fn (ChallengeCertificate $c) => [
                    'child_id' => $c->child_user_id,
                    'outcome' => $c->outcome->value,
                    'reason' => $c->reason?->value,
                    'care_score' => $c->care_score,
                    'number' => $c->number,
                    'started_at' => $this->iso($c->started_at),
                    'completed_at' => $this->iso($c->completed_at),
                    'completed_local_date' => $c->localDate(),
                    'child_name' => $c->child_name,
                    'pet_name' => $c->pet_name,
                    'locale' => $c->locale,
                    'generated_at' => $this->iso($c->generated_at),
                    'pdf_url' => $this->certificates->signedPdfUrl($c, $expires),
                ])->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * Care Score + traffic light per child and pet — the same numbers the
     * parent dashboard shows (FamilyDashboardService / CareScoreService).
     *
     * @return array{children: list<array<string, mixed>>, pets: list<array<string, mixed>>}
     */
    private function scores(Family $family, User $viewer): array
    {
        $board = $this->dashboard->family($family, $viewer);

        return [
            'children' => collect($board['children'])->map(fn (array $c) => [
                'child_id' => $c['id'],
                'care_score' => $c['care_score'] ?? null,
                'traffic_light' => $c['traffic_light'] ?? null,
                'progress' => $c['progress'] ?? null,
                'last_7_days' => $c['stats'] ?? null,
            ])->values()->all(),
            'pets' => collect($board['pets'])->map(fn (array $p) => [
                'pet_id' => $p['id'],
                'care_score' => $p['care_score'] ?? null,
                'traffic_light' => $p['traffic_light'] ?? null,
            ])->values()->all(),
        ];
    }

    private function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return ($value instanceof \DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse((string) $value, 'UTC'))->utc()->toIso8601String();
    }

    private function date(mixed $value): ?string
    {
        return $value === null ? null : substr((string) $value, 0, 10);
    }
}
