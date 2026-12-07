<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * iOS app transfer to another Apple developer team (docs/engineering/IOS_APP_TRANSFER.md, A4 + C3).
 *
 * Apple's `sub` is team-scoped. Before the transfer `apple:transfer-prepare` stores, per Apple
 * identity, the `transfer_sub` Apple issued for the recipient team (`transfer_team_id`). After the
 * transfer the new team exchanges it for its own `sub` (`apple:transfer-complete`, or the
 * `transfer_sub` claim of the next sign-in); the old team-scoped value is kept in
 * `legacy_subject` and `migrated_at` marks the switch. All nullable — existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_social_accounts', function (Blueprint $table) {
            $table->string('transfer_sub', 255)->nullable()->after('email');
            $table->string('transfer_team_id', 20)->nullable()->after('transfer_sub');
            $table->timestamp('transfer_sub_fetched_at')->nullable()->after('transfer_team_id');
            $table->string('legacy_subject', 255)->nullable()->after('transfer_sub_fetched_at');
            $table->timestamp('migrated_at')->nullable()->after('legacy_subject');

            $table->unique(['provider', 'transfer_sub']);
        });
    }

    public function down(): void
    {
        Schema::table('user_social_accounts', function (Blueprint $table) {
            $table->dropUnique(['provider', 'transfer_sub']);
            $table->dropColumn(['transfer_sub', 'transfer_team_id', 'transfer_sub_fetched_at', 'legacy_subject', 'migrated_at']);
        });
    }
};
