<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M6-S20 (David 2026-12-24): service e-mails to parents sent by our own server (trial ending / ended,
 * nobody cared for the pet, challenge finished). Expand-only:
 *
 *  - `lifecycle_emails`: one row per parent + event (`dedupe_key`), written together with the
 *    `outbound_emails` row, so every event is e-mailed at most once. The queue row is deleted after
 *    a while (LifecycleEmailService::prune), this one stays without any content.
 *  - `users.lifecycle_emails_off_at`: the parent pressed »no more reminders« in such an e-mail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lifecycle_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outbound_email_id')->nullable()->index()->constrained('outbound_emails')->nullOnDelete();
            $table->string('kind', 40);
            $table->string('dedupe_key', 120);
            $table->timestamp('created_at');

            $table->unique(['user_id', 'dedupe_key']);
            $table->index(['pet_id', 'kind', 'created_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('lifecycle_emails_off_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('lifecycle_emails_off_at'));
        Schema::dropIfExists('lifecycle_emails');
    }
};
