<?php

use App\Enums\PushType;
use App\Services\VetRecoveryService;

/*
| Every push type answers each per-type rule (prod 2026-12-15…19: `medicine_due`
| had no TTL → UnhandledMatchError in SendPushNotification, the push was never sent).
*/

it('gives every push type a TTL and an Android channel', function (PushType $type) {
    expect($type->ttlSeconds())->toBeInt()->toBeGreaterThan(0)
        ->and($type->androidChannel())->toBeIn(['alarm', 'default']);
})->with(PushType::cases());

it('keeps »medicine due« deliverable for the dose window only', function () {
    expect(PushType::MedicineDue->ttlSeconds())->toBe(VetRecoveryService::DOSE_WINDOW_MINUTES * 60);
});
