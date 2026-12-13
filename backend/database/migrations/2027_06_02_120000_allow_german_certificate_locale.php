<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * German in the app (David 2026-12-13, Austria first): a parent may generate the
 * responsibility certificate in German. The CHECK used to allow only en / sl.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        DB::statement('ALTER TABLE challenge_certificates DROP CONSTRAINT IF EXISTS challenge_certificates_locale_check');
        DB::statement("ALTER TABLE challenge_certificates ADD CONSTRAINT challenge_certificates_locale_check CHECK (locale IS NULL OR locale IN ('en', 'sl', 'de'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        // A German certificate keeps its PDF; only the stored language falls back to English.
        DB::statement("UPDATE challenge_certificates SET locale = 'en' WHERE locale = 'de'");
        DB::statement('ALTER TABLE challenge_certificates DROP CONSTRAINT IF EXISTS challenge_certificates_locale_check');
        DB::statement("ALTER TABLE challenge_certificates ADD CONSTRAINT challenge_certificates_locale_check CHECK (locale IS NULL OR locale IN ('en', 'sl'))");
    }
};
