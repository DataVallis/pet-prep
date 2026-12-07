<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-T01 (TRIAL_SPEC, David 2026-12-07): the 7-day trial replaces the free mutt
 * for new app builds. Expand-only (every existing row keeps its meaning):
 *
 *  - `families.trial_claimed_at` / `families.trial_pet_id`: the family's ONE trial
 *    (T5) — claimed when the trial pet is created (PIN login, under the family row
 *    lock), never released. Null on every existing family.
 *  - `pets.trial_granted`: this pet got the family's trial — at birth its
 *    `trial_ends_at` is the birth + 7 days instead of the birth (Pet::giveBirth).
 *    False on every existing pet.
 *  - `pets.trial_reminders_sent`: bitmask of the parent trial reminders already
 *    decided (TrialReminderService): 1 = the day before the end, 2 = 7 days after,
 *    4 = 30 days after. The end itself is the lock push (ChallengeService).
 *  - `pets.trial_build`: the pet was created from a trial build's PIN (`trial_v1`). Its plan
 *    can never become free — a refunded trial-build mutt is re-locked like a paid breed
 *    (QA #1810 M1). False on every existing pet.
 *  - push type `trial_follow_up` (the +7 / +30 day reminders; `trial_ending` exists).
 */
return new class extends Migration
{
    private const TYPE = 'trial_follow_up';

    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->boolean('trial_granted')->default(false);
            $table->unsignedSmallInteger('trial_reminders_sent')->default(0);
            $table->boolean('trial_build')->default(false);
        });
        Schema::table('families', function (Blueprint $table) {
            $table->timestamp('trial_claimed_at')->nullable();
            $table->foreignId('trial_pet_id')->nullable()->constrained('pets')->nullOnDelete();
        });
        // The reminder scan (TrialReminderService::processDue): unpaid trial pets only.
        DB::statement('CREATE INDEX pets_trial_reminder_idx ON pets (trial_ends_at, id) WHERE trial_granted AND challenge_paid_at IS NULL');

        $types = $this->allowedPushTypes();
        if (! in_array(self::TYPE, $types, true)) {
            $this->replacePushTypes([...$types, self::TYPE]);
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS pets_trial_reminder_idx');
        DB::table('push_notifications')->where('type', self::TYPE)->delete();
        $this->replacePushTypes(array_values(array_filter($this->allowedPushTypes(), fn (string $t) => $t !== self::TYPE)));

        Schema::table('families', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trial_pet_id');
            $table->dropColumn('trial_claimed_at');
        });
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['trial_granted', 'trial_reminders_sent', 'trial_build']);
        });
    }

    /** @return list<string> */
    private function allowedPushTypes(): array
    {
        $row = DB::selectOne("SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE conname = 'push_notifications_type_check'");
        if ($row === null) {
            throw new RuntimeException('Constraint push_notifications_type_check not found.');
        }
        preg_match_all("/'((?:[^']|'')*)'/", (string) $row->def, $matches);

        return array_values(array_unique(array_map(fn (string $v) => str_replace("''", "'", $v), $matches[1])));
    }

    /** @param  list<string>  $values */
    private function replacePushTypes(array $values): void
    {
        $list = implode(', ', array_map(fn (string $v) => "'".str_replace("'", "''", $v)."'", $values));
        DB::statement('ALTER TABLE push_notifications DROP CONSTRAINT IF EXISTS push_notifications_type_check');
        DB::statement("ALTER TABLE push_notifications ADD CONSTRAINT push_notifications_type_check CHECK (type IN ({$list})) NOT VALID");
        DB::statement('ALTER TABLE push_notifications VALIDATE CONSTRAINT push_notifications_type_check');
    }
};
