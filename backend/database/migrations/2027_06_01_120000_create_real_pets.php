<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-P02 »Moj pravi ljubljenček« (Phase 2, PHASE2_SPEC §6): the family's REAL pet — profile,
 * daily tasks the children tick, health reminders and a simple log (weight, walks, done health
 * items). New tables only (expand); nothing existing changes. Behind the admin switch
 * `app_settings.real_pet` (default off).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('real_pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('species', 8);
            $table->string('name', 40);
            $table->string('breed_slug', 64)->nullable();
            $table->string('breed_name', 60)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('sex', 8)->nullable();
            $table->date('arrived_on')->nullable();
            // The virtual pet whose challenge led here (»Dobili smo …« at the certificate), if any.
            $table->foreignId('from_pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->timestamps();
            $table->index('family_id');
        });
        DB::statement("ALTER TABLE real_pets ADD CONSTRAINT real_pets_species_check CHECK (species IN ('dog', 'cat'))");
        DB::statement("ALTER TABLE real_pets ADD CONSTRAINT real_pets_sex_check CHECK (sex IS NULL OR sex IN ('male', 'female'))");

        Schema::create('real_pet_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_pet_id')->constrained()->cascadeOnDelete();
            // A preset (the app translates it) or `custom` with the parent's own title.
            $table->string('kind', 24);
            $table->string('title', 60)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['real_pet_id', 'position']);
        });
        DB::statement("ALTER TABLE real_pet_tasks ADD CONSTRAINT real_pet_tasks_kind_check CHECK (kind IN ('walk_morning', 'walk_evening', 'feed_morning', 'feed_evening', 'water', 'litter', 'play', 'brush', 'custom'))");

        Schema::create('real_pet_task_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('real_pet_tasks')->cascadeOnDelete();
            // The family's calendar day (family zone) the task was done for.
            $table->date('local_date');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('checked_at');
            $table->unique(['task_id', 'local_date']);
        });

        Schema::create('real_pet_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_pet_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('title', 60)->nullable();
            $table->date('next_due_on')->nullable();
            $table->unsignedSmallInteger('repeat_days')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['real_pet_id', 'next_due_on']);
        });
        DB::statement("ALTER TABLE real_pet_reminders ADD CONSTRAINT real_pet_reminders_kind_check CHECK (kind IN ('vaccination', 'parasites', 'vet_check', 'medication', 'grooming', 'other'))");

        Schema::create('real_pet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_pet_id')->constrained()->cascadeOnDelete();
            $table->string('type', 8);
            $table->date('on_date');
            $table->unsignedInteger('weight_grams')->nullable();
            $table->unsignedSmallInteger('minutes')->nullable();
            // type health: the reminder that was done (copy of its kind / title survives its deletion).
            $table->foreignId('reminder_id')->nullable()->constrained('real_pet_reminders')->nullOnDelete();
            $table->string('kind', 16)->nullable();
            $table->string('title', 60)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['real_pet_id', 'type', 'on_date']);
        });
        DB::statement("ALTER TABLE real_pet_entries ADD CONSTRAINT real_pet_entries_type_check CHECK (type IN ('weight', 'walk', 'health'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('real_pet_entries');
        Schema::dropIfExists('real_pet_reminders');
        Schema::dropIfExists('real_pet_task_checks');
        Schema::dropIfExists('real_pet_tasks');
        Schema::dropIfExists('real_pets');
    }
};
