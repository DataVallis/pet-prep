<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * E-mail verification + forgotten password (ROADMAP M2-10b, 2026-12-06).
 *
 *  - auth_codes: one-time 6-digit codes (only an HMAC of the code is stored), one live code per
 *    user and purpose (email_verification | password_reset).
 *  - outbound_emails.user_id (cascade — the account's e-mails go with the account) and
 *    outbound_emails.secret (encrypted cast): the code travels to the sender only encrypted and is
 *    wiped as soon as the row is sent, failed or cancelled; the stored HTML holds a placeholder.
 *  - Existing accounts are NOT locked out: every user that has an e-mail and no verification yet
 *    counts as verified from its creation (David via coordinator 2026-12-06: »obstoječi računi naj
 *    veljajo za potrjene«). Verification never blocks the app anyway.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('purpose', 32);
            // The address the code was sent to (lower case) — a code for an old address never verifies a new one.
            $table->string('email', 255);
            $table->string('code_hash', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'purpose']);
        });

        // Mirrors App\Enums\AuthCodePurpose.
        DB::statement("ALTER TABLE auth_codes ADD CONSTRAINT auth_codes_purpose_check CHECK (purpose IN ('email_verification', 'password_reset'))");

        Schema::table('outbound_emails', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('shop_order_id')->constrained('users')->cascadeOnDelete();
            $table->text('secret')->nullable()->after('attachments');
        });

        DB::table('users')
            ->whereNotNull('email')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('outbound_emails', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('secret');
        });
        Schema::dropIfExists('auth_codes');
    }
};
