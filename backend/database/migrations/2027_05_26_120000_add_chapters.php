<?php

use App\Services\ChapterService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chapters (CHAPTERS_SPEC, David 2026-12-05 O1–O7): chapter 2 »Najstnik« of the same pet.
 *
 *  - pets.chapter (1 = the 12-week challenge, 2 = »Najstnik«; 3 reserved), chapter_started_at
 *    (purchase of the current chapter ≥ 2), chapter_credit_id, chapter_revoked_at (refund);
 *  - pets.age_frozen_at / age_resumed_from_months (O1: the dog stops ageing at the end of a
 *    chapter until the next one is bought; LifeStageService::ageMonthsAt);
 *  - chapter_credits (one per store purchase of a chapter product, redeemed by the parent);
 *  - challenge_certificates.chapter + unique (pet, child, chapter), reason `milestone`.
 *
 * Existing data (QA: migration on existing data): every born challenge pet whose 12 weeks are
 * already over gets age_frozen_at = now — it keeps the age it has today (never younger) and stops
 * ageing from this deploy on. Nothing else changes for them.
 */
return new class extends Migration
{
    private const ENVIRONMENTS = "'SANDBOX', 'PRODUCTION'";

    public function up(): void
    {
        Schema::create('chapter_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignId('purchase_event_id')->unique()->constrained('purchase_events');
            $table->string('product_id', 255);
            $table->unsignedSmallInteger('chapter');
            $table->string('store', 32)->nullable();
            $table->string('environment', 16)->nullable();
            $table->string('transaction_id', 255)->nullable();
            $table->timestamp('purchased_at');
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->string('redeem_key', 255)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 32)->nullable();
            $table->string('revoke_event_id', 128)->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->unsignedBigInteger('transferred_from_family_id')->nullable();
            $table->timestamps();

            $table->index(['family_id', 'assigned_at']);
            $table->unique(['family_id', 'redeem_key']);
        });
        DB::statement('CREATE UNIQUE INDEX chapter_credits_one_per_transaction ON chapter_credits (transaction_id) WHERE transaction_id IS NOT NULL AND revoked_at IS NULL');
        DB::statement('ALTER TABLE chapter_credits ADD CONSTRAINT chapter_credits_environment_check CHECK (environment IS NULL OR environment IN ('.self::ENVIRONMENTS.'))');
        DB::statement('ALTER TABLE chapter_credits ADD CONSTRAINT chapter_credits_chapter_check CHECK (chapter BETWEEN 2 AND 3)');
        DB::statement("ALTER TABLE chapter_credits ADD CONSTRAINT chapter_credits_revoke_check CHECK ((revoked_at IS NULL AND revoke_reason IS NULL) OR (revoked_at IS NOT NULL AND revoke_reason IN ('refund')))");

        Schema::table('pets', function (Blueprint $table) {
            $table->unsignedSmallInteger('chapter')->default(1);
            $table->timestamp('chapter_started_at')->nullable();
            $table->foreignId('chapter_credit_id')->nullable()->constrained('chapter_credits')->nullOnDelete();
            $table->timestamp('chapter_revoked_at')->nullable();
            $table->timestamp('age_frozen_at')->nullable();
            $table->unsignedSmallInteger('age_resumed_from_months')->nullable();
        });
        DB::statement('ALTER TABLE pets ADD CONSTRAINT pets_chapter_check CHECK (chapter BETWEEN 1 AND 3)');
        DB::statement('ALTER TABLE pets ADD CONSTRAINT pets_chapter_started_check CHECK ((chapter = 1) = (chapter_started_at IS NULL))');

        Schema::table('challenge_certificates', function (Blueprint $table) {
            $table->unsignedSmallInteger('chapter')->default(1);
            $table->dropUnique(['pet_id', 'child_user_id']);
            $table->unique(['pet_id', 'child_user_id', 'chapter']);
        });
        DB::statement('ALTER TABLE challenge_certificates DROP CONSTRAINT IF EXISTS challenge_certificates_reason_check');
        DB::statement("ALTER TABLE challenge_certificates ADD CONSTRAINT challenge_certificates_reason_check CHECK (
            (outcome = 'certificate' AND reason IS NULL AND number IS NOT NULL)
            OR (outcome = 'report' AND reason IN ('low_score', 'game_over', 'milestone') AND number IS NULL))");

        // O1 for pets whose 12 weeks are already over: they keep today's age and stop here.
        ChapterService::freezeFinishedChapterOne(now()->startOfSecond());
    }

    public function down(): void
    {
        DB::table('challenge_certificates')->where('chapter', '>', 1)->delete();
        DB::table('challenge_certificates')->where('reason', 'milestone')->delete();
        DB::statement('ALTER TABLE challenge_certificates DROP CONSTRAINT IF EXISTS challenge_certificates_reason_check');
        DB::statement("ALTER TABLE challenge_certificates ADD CONSTRAINT challenge_certificates_reason_check CHECK (
            (outcome = 'certificate' AND reason IS NULL AND number IS NOT NULL)
            OR (outcome = 'report' AND reason IN ('low_score', 'game_over') AND number IS NULL))");
        Schema::table('challenge_certificates', function (Blueprint $table) {
            $table->dropUnique(['pet_id', 'child_user_id', 'chapter']);
            $table->unique(['pet_id', 'child_user_id']);
            $table->dropColumn('chapter');
        });

        DB::statement('ALTER TABLE pets DROP CONSTRAINT IF EXISTS pets_chapter_started_check');
        DB::statement('ALTER TABLE pets DROP CONSTRAINT IF EXISTS pets_chapter_check');
        Schema::table('pets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chapter_credit_id');
            $table->dropColumn(['chapter', 'chapter_started_at', 'chapter_revoked_at', 'age_frozen_at', 'age_resumed_from_months']);
        });

        Schema::dropIfExists('chapter_credits');
    }
};
