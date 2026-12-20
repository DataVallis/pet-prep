<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M6-P05 »Moj pravi ljubljenček« subscription (PHASE2_SPEC §6 P7): one row per family — the
 * state of its store subscription as RevenueCat last reported it. New table only (expand).
 * Written only by RealPet\RealPetSubscriptionService from the RevenueCat webhook.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('real_pet_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('product_id', 100);
            $table->string('store', 32)->nullable();
            $table->string('environment', 16)->nullable();
            $table->string('original_transaction_id', 255)->nullable();
            // Access runs until this instant (RevenueCat `expiration_at_ms`); null = not known yet.
            $table->timestamp('expires_at')->nullable();
            $table->boolean('will_renew')->default(true);
            // `event_timestamp_ms` of the event that last changed the row — an older event changes nothing.
            $table->timestamp('last_event_at')->nullable();
            $table->string('last_event_type', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('real_pet_subscriptions');
    }
};
