<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin MCP server (David 2026-12-08): personal bearer tokens of superadmins for
 * POST /mcp and the audit log of every MCP request. New tables only — nothing
 * existing changes. Only the SHA-256 of a token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_mcp_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('token_hash', 64)->unique();
            // First characters of the plain token (»ppmcp_ab12…«) so the admin can tell tokens apart.
            $table->string('token_prefix', 16);
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('admin_mcp_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_mcp_token_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 60);
            $table->string('tool', 60)->nullable();
            $table->json('arguments')->nullable();
            // ok | error | denied
            $table->string('outcome', 16);
            $table->string('error', 255)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_mcp_calls');
        Schema::dropIfExists('admin_mcp_tokens');
    }
};
