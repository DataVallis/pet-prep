<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-A05 call minutes of the phone receptionist (PHASE2_SPEC §7 A8): what a family was given or
 * bought (grants) and what its calls used. New tables only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('real_pet_call_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            // The parent who bought it: a store account that moves takes only its own purchases along.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // included = with one paid subscription period, ends with it; bought = a pack, never expires.
            $table->string('kind', 8);
            $table->string('product_id', 255);
            $table->string('store', 32)->nullable();
            $table->string('environment', 16)->nullable();
            // One store transaction gives minutes once, also when its event is sent again.
            $table->string('transaction_id', 300)->unique();
            $table->unsignedInteger('seconds');
            $table->unsignedInteger('used_seconds')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['family_id', 'revoked_at']);
        });
        DB::statement("ALTER TABLE real_pet_call_grants ADD CONSTRAINT rpc_grants_kind_check CHECK ((kind = 'included' AND expires_at IS NOT NULL) OR (kind = 'bought' AND expires_at IS NULL))");
        DB::statement('ALTER TABLE real_pet_call_grants ADD CONSTRAINT rpc_grants_used_check CHECK (used_seconds <= seconds)');

        // Length only: no phone number, no recording, no text.
        Schema::create('real_pet_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 191)->unique();
            $table->unsignedInteger('max_seconds');
            // [{grant_id, seconds}] taken when the call began; finish() gives the unused part back.
            $table->jsonb('reserved')->default('[]');
            $table->unsignedInteger('seconds')->nullable();
            $table->unsignedInteger('charged_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->index(['family_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('real_pet_calls');
        Schema::dropIfExists('real_pet_call_grants');
    }
};
