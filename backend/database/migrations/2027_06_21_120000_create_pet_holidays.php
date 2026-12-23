<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-N03 (PRODUCT_SPEC §14.3): a family holiday with a pet-sitter — the pet waits in a hard stop
 * for these pet-local days; the child prepares the care beforehand. Expand only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Pet-local dates, both inclusive.
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 12)->default('planned');
            // The tick switched the hard stop on (so the end switches it off again).
            $table->boolean('paused_pet')->default(false);
            $table->string('sitter', 20)->nullable();
            $table->json('packed')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });
        DB::statement("CREATE UNIQUE INDEX pet_holidays_open_unique ON pet_holidays (pet_id) WHERE status IN ('planned', 'active')");
        DB::statement("ALTER TABLE pet_holidays ADD CONSTRAINT pet_holidays_status_check CHECK (status IN ('planned', 'active', 'finished', 'cancelled'))");
        DB::statement('ALTER TABLE pet_holidays ADD CONSTRAINT pet_holidays_dates_check CHECK (ends_on >= starts_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_holidays');
    }
};
