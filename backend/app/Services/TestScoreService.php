<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Pet;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * M5-12 (David 2026-12-22): a test Care Score, so the team can walk through the end of a
 * challenge (certificate) on its own pet. Sets `pets.test_score_floor`: CareScoreService never
 * reports the overall / final score below it. The routine ledger, the illnesses and the
 * activity log stay untouched, so clearing the floor brings the real score back.
 *
 * Only for an internal / test family (Family::isInternal — left out of the investor
 * statistics), never for a real one; counting the family again clears its floors. A
 * certificate that is already written keeps its score.
 */
class TestScoreService
{
    public function set(Pet $pet, int $floor): void
    {
        if ($floor < 1 || $floor > 100) {
            throw new DomainException('test_score_out_of_range');
        }

        DB::transaction(function () use ($pet, $floor): void {
            // Same family lock as setInternal(): no floor can slip into a family being counted again.
            $family = Family::whereKey($pet->family_id)->lockForUpdate()->first();
            if ($family === null || ! $family->isInternal()) {
                throw new DomainException('test_score_internal_family_only');
            }
            DB::table('pets')->where('id', $pet->id)->update(['test_score_floor' => $floor]);
        });

        $this->log($pet, $floor);
    }

    public function clear(Pet $pet): void
    {
        DB::table('pets')->where('id', $pet->id)->update(['test_score_floor' => null]);

        $this->log($pet, null);
    }

    /** Toggle the family's internal flag; a family that is counted again loses its test scores. */
    public function setInternal(Family $family, bool $internal): void
    {
        DB::transaction(function () use ($family, $internal): void {
            Family::whereKey($family->id)->lockForUpdate()->first();
            $family->forceFill(['is_internal' => $internal])->save();
            if (! $family->isInternal()) {
                DB::table('pets')->where('family_id', $family->id)->whereNotNull('test_score_floor')->update(['test_score_floor' => null]);
            }
        });
    }

    private function log(Pet $pet, ?int $floor): void
    {
        $pet->setAttribute('test_score_floor', $floor)->syncOriginalAttribute('test_score_floor');

        Log::info('Admin changed a test care score', [
            'event' => 'admin_test_score',
            'pet_id' => $pet->id,
            'floor' => $floor,
            'admin_user_id' => auth()->id(),
        ]);
    }
}
