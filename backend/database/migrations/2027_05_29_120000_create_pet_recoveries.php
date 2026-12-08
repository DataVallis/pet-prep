<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-V01 (VET_RECOVERY_SPEC, David 2026-12-08): recovery after an illness — the
 * vet lesson (quiz, per child), the vet's task and the medicine (rehab), 3 points
 * each, so an illness costs between −1 and −10.
 *
 * New tables only (expand). Only illnesses that start after this migration get a
 * recovery (David: »Samo nove bolezni«); older illnesses keep −10.
 * Push type `medicine_due` (a dose window opened) is added to the constraint.
 * Rollback deletes the `medicine_due` push rows (the constraint can't hold them otherwise).
 */
return new class extends Migration
{
    private const TYPE = 'medicine_due';

    public function up(): void
    {
        Schema::create('pet_recoveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            // = pet_status_periods.started_at of the illness (kind illness).
            $table->timestamp('illness_started_at');
            $table->string('cause', 16); // hygiene | walk
            $table->timestamp('returned_at')->nullable();
            $table->date('days_from')->nullable();
            $table->date('days_to')->nullable();
            $table->string('task_status', 16)->default('pending');
            $table->string('rehab_status', 16)->default('pending');
            $table->timestamp('task_progress_at')->nullable();
            $table->timestamps();
            $table->unique(['pet_id', 'illness_started_at']);
        });
        DB::statement("ALTER TABLE pet_recoveries ADD CONSTRAINT pet_recoveries_cause_check CHECK (cause IN ('hygiene', 'walk'))");
        DB::statement("ALTER TABLE pet_recoveries ADD CONSTRAINT pet_recoveries_task_status_check CHECK (task_status IN ('pending', 'active', 'passed', 'failed'))");
        DB::statement("ALTER TABLE pet_recoveries ADD CONSTRAINT pet_recoveries_rehab_status_check CHECK (rehab_status IN ('pending', 'active', 'passed', 'failed'))");
        // The minutely tick only reads unfinished recoveries.
        DB::statement("CREATE INDEX pet_recoveries_open_idx ON pet_recoveries (pet_id) WHERE task_status IN ('pending', 'active') OR rehab_status IN ('pending', 'active')");

        Schema::create('pet_recovery_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recovery_id')->constrained('pet_recoveries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            // The running attempt (question ids + option order); server only.
            $table->json('current')->nullable();
            $table->timestamp('passed_at')->nullable();
            $table->timestamps();
            $table->unique(['recovery_id', 'user_id']);
        });

        Schema::create('pet_recovery_doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recovery_id')->constrained('pet_recoveries')->cascadeOnDelete();
            $table->unsignedSmallInteger('slot');
            $table->string('form', 16);
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->timestamp('given_at')->nullable();
            $table->foreignId('given_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('excused')->default(false);
            $table->boolean('push_decided')->default(false);
            $table->timestamps();
            $table->unique(['recovery_id', 'slot']);
        });
        DB::statement("ALTER TABLE pet_recovery_doses ADD CONSTRAINT pet_recovery_doses_form_check CHECK (form IN ('tablet', 'liquid', 'spot_on', 'ear_drops', 'eye_drops'))");

        $types = $this->allowedPushTypes();
        if (! in_array(self::TYPE, $types, true)) {
            $this->replacePushTypes([...$types, self::TYPE]);
        }
    }

    public function down(): void
    {
        DB::table('push_notifications')->where('type', self::TYPE)->delete();
        $this->replacePushTypes(array_values(array_filter($this->allowedPushTypes(), fn (string $t) => $t !== self::TYPE)));

        Schema::dropIfExists('pet_recovery_doses');
        Schema::dropIfExists('pet_recovery_lessons');
        Schema::dropIfExists('pet_recoveries');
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
        DB::statement("ALTER TABLE push_notifications ADD CONSTRAINT push_notifications_type_check CHECK (type IN ({$list}))");
    }
};
