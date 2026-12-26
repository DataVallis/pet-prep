<?php

namespace App\Services;

use App\Enums\PetPlan;
use App\Enums\Species;
use App\Events\PetUpdated;
use App\Exceptions\FamilyException;
use App\Exceptions\PairingException;
use App\Models\Family;
use App\Models\Pet;
use App\Models\User;
use App\Services\Results\PetProfileChoice;
use Illuminate\Support\Facades\DB;

/**
 * M2-07 (PRODUCT_SPEC §7 »Po game overu«): after game over (»Virtual Shelter«) a
 * parent starts the child again — a new pet chosen like for a new child (since
 * M6-T01 a new 12-week challenge: the family's unused trial, else a new purchase,
 * PAYMENTS_SPEC P7; old builds without the trial still get the free plan) or joining another
 * active pet of the family. The game-over pet is never revived (P7) and stays in
 * the family history. M6-C08: the same start serves a child whose story was finished
 * (»Zaključimo zgodbo«) — that pet stays in the memories.
 *
 * No new PIN: the child is already signed in on their devices. The new pet is
 * created unborn for this child (the child signs a new contract on the next
 * state fetch — the child API serves the active pet first, User::currentPet());
 * a broadcast on the game-over pet's channel makes an open child app refetch.
 * A device signed in later (PIN re-login, »Igraj kot«) lands on the new pet too.
 */
class PetRestartService
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly PairingService $pairing,
        private readonly ChildProfileService $profiles,
    ) {}

    /**
     * @return array{pet: Pet, child: User, joined_existing: bool, previous_pet_id: int}
     *
     * @throws FamilyException not_a_parent (403), child_not_found (404), child_has_active_pet (409),
     *                         no_game_over (409), pet_not_joinable (422), app_update_required (422),
     *                         breed_locked / breed_species_mismatch / species_unavailable /
     *                         colour_invalid / challenge_requires_paid_breed /
     *                         free_plan_unavailable / age_stage_unavailable (422)
     */
    public function start(User $parent, mixed $childId, ?int $joinPetId, ?PetProfileChoice $profile, PetPlan $plan, bool $planChosen): array
    {
        if (! $parent->isParent()) {
            throw new FamilyException('not_a_parent', 'Only a parent can start a new pet.', 403);
        }

        // Warm the cats-switch cache outside the row locks (as ChildPinLoginService does).
        app(AppSettingsService::class)->storedCats();

        return DB::transaction(function () use ($parent, $childId, $joinPetId, $profile, $plan, $planChosen): array {
            // Lock order (backend/CLAUDE.md): parent user row → child user row → family row.
            User::whereKey($parent->id)->lockForUpdate()->first();

            $child = $this->profiles->childOfParentFamily($parent, $childId);
            if ($child === null || ! $parent->can('manageChild', $child)) {
                throw new FamilyException('child_not_found', 'No such child in your family.', 404);
            }
            $child = User::whereKey($child->id)->lockForUpdate()->firstOrFail();

            $family = $this->families->familyOf($parent);
            Family::whereKey($family->id)->lockForUpdate()->first();

            if ($child->activePet() !== null) {
                throw new FamilyException('child_has_active_pet', 'This child already looks after a pet.', 409);
            }
            $previous = $child->currentPet();
            // M6-C08: also after »Zaključimo zgodbo« — the old pet stays in the memories.
            if ($previous === null || (! $previous->is_game_over && ! $previous->isInMemories())) {
                // A child who never had a pet is paired with a PIN (it carries the first device).
                throw new FamilyException('no_game_over', 'A new pet is only for a child whose pet went to the shelter or whose story is finished.', 409);
            }

            $childFeatures = array_values(array_map('strval', (array) ($child->client_features ?? [])));
            $freeBreedChallenge = false;
            $offerTrial = false;

            if ($joinPetId === null) {
                $species = $profile?->species ?? Species::Dog;
                if (! SpeciesAvailability::appSupports($species, $childFeatures)) {
                    throw new FamilyException('app_update_required', 'The child\'s app has to be updated for this pet.');
                }
                if ($profile !== null) {
                    $this->pairing->assertSpeciesAllowed($profile, $family);
                    $this->pairing->assertProfileAllowed($profile, $plan);
                    $this->pairing->assertColourAllowed($profile);
                }
                if ($planChosen) {
                    $this->pairing->assertPlanAllowed($profile, $plan);
                }
                // M6-T01 (QA #1810 M3): a trial build has no free plan and only puppies / kittens;
                // the family's unclaimed trial goes to this pet (PairingService::createPet).
                [$plan, $planChosen] = PairingService::applyTrialRules($profile, $plan, $planChosen);
                $offerTrial = PairingService::offersTrial($profile);
                if (! $planChosen) {
                    $plan = PairingService::defaultPlanFor($profile?->breed ?? $species->freeBreed());
                }
                // M6-U02: »free breed + challenge« is the parent's choice (their build's features).
                $freeBreedChallenge = PairingService::allowsFreeBreedChallenge($profile);
                // M5-R02: features = the parent's build ∩ the child's device (both apps must show them).
                $profile = $profile?->withOnlyFeatures($childFeatures);
            } else {
                $joined = Pet::where('family_id', $family->id)->find($joinPetId);
                if ($joined === null || ! $joined->is_active || $joined->is_game_over) {
                    throw new FamilyException('pet_not_joinable', 'This pet cannot get another caretaker.');
                }
                $species = $joined->speciesValue();
                if (! SpeciesAvailability::appSupports($species, $childFeatures)) {
                    throw new FamilyException('app_update_required', 'The child\'s app has to be updated for this pet.');
                }
            }

            try {
                ['pet' => $pet, 'joined_existing' => $joinedExisting] = $this->pairing->attachChildToPet(
                    $family, $child, $joinPetId, $profile, $plan, $freeBreedChallenge, $offerTrial,
                );
            } catch (PairingException $e) {
                throw new FamilyException('pet_not_joinable', $e->getMessage());
            }

            // An open child app listens on the game-over pet's channel: any event refetches
            // the state, which now serves the new pet (contract first).
            PetUpdated::afterCommit($previous, 'new_pet_started');

            return ['pet' => $pet, 'child' => $child, 'joined_existing' => $joinedExisting, 'previous_pet_id' => $previous->id];
        });
    }
}
