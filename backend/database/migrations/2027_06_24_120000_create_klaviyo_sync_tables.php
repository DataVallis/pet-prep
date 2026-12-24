<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-S19 (David 2026-12-24: »da vse sinhronizira … da v Klaviyo tudi smiselno dela liste«):
 *
 *  - klaviyo_profiles: one row per address we sent to Klaviyo — hash of the last payload (what
 *    changed is sent again), the lists it was offered to, and `excluded_at` (the person asked an
 *    admin to be erased but keeps an app account: never sent again). A row whose address belongs to
 *    no contact and no app parent any more is an orphan: its Klaviyo profile is deleted.
 *  - klaviyo_objects: ids of the lists and segments the sync created (or adopted by name), so a
 *    rename or a deletion David makes in Klaviyo is respected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klaviyo_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255)->unique();
            $table->char('payload_hash', 64)->nullable();
            $table->jsonb('lists')->default('[]');
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('excluded_at')->nullable();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE klaviyo_profiles ADD CONSTRAINT klaviyo_profiles_email_lower_check CHECK (email = lower(email))');

        Schema::create('klaviyo_objects', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 8);
            $table->string('key', 64);
            $table->string('klaviyo_id', 64);
            $table->timestamps();
            $table->unique(['kind', 'key']);
        });
        DB::statement("ALTER TABLE klaviyo_objects ADD CONSTRAINT klaviyo_objects_kind_check CHECK (kind IN ('list', 'segment'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('klaviyo_objects');
        Schema::dropIfExists('klaviyo_profiles');
    }
};
