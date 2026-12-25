<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M6-A01 AI assistant of »Moj pravi ljubljenček« (PHASE2_SPEC §7): consent per parent, the chat
 * per real pet, the monthly counter per family, the pet's own vet, and the ledger purpose
 * `assistant` (its own budget). New tables / nullable columns only.
 */
return new class extends Migration
{
    private const PURPOSES = "'lab', 'reference_image', 'state_video', 'quality_check', 'item_media'";

    public function up(): void
    {
        Schema::table('real_pets', function (Blueprint $table) {
            $table->string('vet_name', 80)->nullable();
            $table->string('vet_phone', 32)->nullable();
        });

        // Kept after a withdrawal (revoked_at) as the proof of what was agreed and when.
        Schema::create('real_pet_assistant_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('version', 16);
            $table->timestamp('accepted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->index('user_id');
        });

        Schema::create('real_pet_assistant_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_pet_id')->constrained()->cascadeOnDelete();
            // The parent who asked (also on the answer): a deleted account takes the exchange along.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reply_to_id')->nullable()->constrained('real_pet_assistant_messages')->cascadeOnDelete();
            $table->string('role', 12);
            $table->string('status', 12);
            // Encrypted by the model (free text about a health problem).
            $table->text('text')->nullable();
            $table->string('urgency', 8)->nullable();
            $table->string('source', 8)->nullable();
            $table->string('locale', 8);
            $table->string('failure', 32)->nullable();
            // The family month the question was counted in (a failed answer gives it back).
            $table->string('usage_month', 7)->nullable();
            $table->boolean('not_emergency')->default(false);
            $table->timestamps();
            $table->index(['real_pet_id', 'id']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
        DB::statement("ALTER TABLE real_pet_assistant_messages ADD CONSTRAINT rpa_messages_role_check CHECK (role IN ('parent', 'assistant'))");
        DB::statement("ALTER TABLE real_pet_assistant_messages ADD CONSTRAINT rpa_messages_status_check CHECK (status IN ('sent', 'pending', 'running', 'answered', 'failed'))");
        DB::statement("ALTER TABLE real_pet_assistant_messages ADD CONSTRAINT rpa_messages_urgency_check CHECK (urgency IS NULL OR urgency IN ('now', 'today', 'soon', 'watch', 'info'))");
        DB::statement("ALTER TABLE real_pet_assistant_messages ADD CONSTRAINT rpa_messages_source_check CHECK (source IS NULL OR source IN ('rule', 'ai'))");

        Schema::create('real_pet_assistant_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7);
            $table->unsignedInteger('messages')->default(0);
            $table->unique(['family_id', 'month']);
        });

        $this->purposes(self::PURPOSES.", 'assistant'");
    }

    public function down(): void
    {
        DB::table('ai_spend_ledger')->where('purpose', 'assistant')->update(['purpose' => 'lab']);
        $this->purposes(self::PURPOSES);
        Schema::dropIfExists('real_pet_assistant_usage');
        Schema::dropIfExists('real_pet_assistant_messages');
        Schema::dropIfExists('real_pet_assistant_consents');
        Schema::table('real_pets', fn (Blueprint $table) => $table->dropColumn(['vet_name', 'vet_phone']));
    }

    private function purposes(string $list): void
    {
        DB::statement('ALTER TABLE ai_spend_ledger DROP CONSTRAINT IF EXISTS ai_spend_ledger_purpose_check');
        DB::statement("ALTER TABLE ai_spend_ledger ADD CONSTRAINT ai_spend_ledger_purpose_check CHECK (purpose IN ({$list})) NOT VALID");
        DB::statement('ALTER TABLE ai_spend_ledger VALIDATE CONSTRAINT ai_spend_ledger_purpose_check');
    }
};
