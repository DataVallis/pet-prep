<?php

namespace App\Http\Controllers;

use App\Exceptions\FamilyException;
use App\Exceptions\PairingException;
use App\Http\Requests\GeneratePinRequest;
use App\Http\Requests\PairChildRequest;
use App\Http\Resources\PairedPetResource;
use App\Models\Pet;
use App\Models\User;
use App\Services\ChildPinLoginService;
use App\Services\PairingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PairingController extends Controller
{
    public const PAIR_REFUSED_MESSAGE = 'This code cannot be used. Ask your parent for a new code.';

    public function __construct(
        private readonly PairingService $pairingService,
        private readonly ChildPinLoginService $childLogins,
    ) {}

    /**
     * Generate a 6-digit, one-time child PIN (15 minutes).
     *
     * With `child_id` (M2-02, preferred): the PIN is for that child profile
     * of the family and is used on the child's device with
     * `POST /api/child/pin-login` (no e-mail, no password). `mode` says what
     * it will do: `new_pet` (first pairing), `join_pet` (with `pet_id`: the
     * child joins that shared pet), `relogin` (already paired child, new
     * device). A new PIN for the child replaces their previous one.
     * 404 `child_not_found`, 422 `pet_not_joinable` | `already_paired` |
     * `breed_locked` | `challenge_requires_paid_breed` (M5-F03: explicit
     * `plan: challenge` for a new pet with a free breed — the mutt / domestic
     * cat; also when no breed / no profile is sent, the mutt being the default)
     * | `breed_species_mismatch` | `species_unavailable` (M5-R06-01)
     * | `colour_invalid` (M5-R21).
     *
     * Optional `species` (M5-R06-01): `dog` (default — old app builds) | `cat`.
     * The breed must belong to it; without `breed` the species' free breed
     * (mutt / domestic cat). Free / paid comes from `breed_configs.premium_unlock`
     * (GET /api/breeds lists it). Cats: available only while the cats switch
     * (/admin → Funkcije, M5-R06-09: everyone, or test families incl. this
     * parent's family; env PETPREP_CATS_ENABLED=true = everyone) allows it
     * AND `features` contains `species_cat`; a cat always needs `origin` +
     * `age_stage`.
     *
     * New pet profile (M5-R01, only without `pet_id`), all or nothing:
     * `origin` bought | adopted and `age_stage` puppy | young | adult |
     * senior (both required as soon as any profile field is sent),
     * optional `breed` (default mutt; a premium breed → 422
     * `breed_locked`, it is unlocked by purchase). The pet is created with
     * this profile (life-stage rules) when the child uses the PIN. **None
     * of the fields** (old app builds) → `pet_profile: null` and a
     * legacy-profile pet that keeps the pre-M5 rules.
     *
     * Optional `colour` (M5-R21, David 2026-10-14): a `key` from the breed's
     * `colours` in GET /api/breeds (paid breeds; needs `breed`) → returned as
     * `pet_profile.colour`; 422 `colour_invalid` for a colour the breed does
     * not have. Omitted → `null`, the colour is sampled by the breed's weights.
     * M6-T02: for the free breed a look key `look-{id}` from its `colours` (the
     * picker's »Videz N«) picks that pool look; omitted → a random pool look.
     *
     * Optional `features` (M5-R02, PR #42): the UI features of this app
     * build (`behaviour_events`, `training`; ≤ 10 strings, unknown values
     * ignored). Stored with the profile; the new pet gets behaviour events
     * (puppy accidents, chewing, take-out) / training (M5-R03 mini-game,
     * daily training routine) only when the feature was sent here AND by
     * the child's device at pin-login. Ignored without a profile and with
     * `pet_id`.
     *
     * Without `child_id` (**deprecated**, `Deprecation: true` header): the
     * PIN is for a child already signed in with e-mail, used with
     * `POST /api/child/pair`; optional `pet_id` = join that pet. The
     * profile fields are refused there (422 validation error); the pet it
     * creates has a legacy profile (pre-M5 rules).
     *
     * POST /api/parent/generate-pin
     */
    public function generatePin(GeneratePinRequest $request): JsonResponse
    {
        $childId = $request->childId();

        try {
            if ($childId !== null) {
                $result = $this->childLogins->generatePin($request->user(), $childId, $request->joinPetId(), $request->petProfile(), $request->plan(), $request->planChosen());

                return response()->json([
                    'pin' => $result['pin'],
                    'expires_at' => $result['expires_at']->toIso8601String(),
                    'expires_in_minutes' => ChildPinLoginService::PIN_EXPIRY_MINUTES,
                    'child_id' => $result['child_id'],
                    // null = new pet (or re-login); otherwise the pet to join.
                    'pet_id' => $result['pet_id'],
                    'mode' => $result['mode'],
                    /**
                     * M5-R01: the new pet's profile the PIN will create (mode new_pet with a profile);
                     * null = join / re-login, or no profile sent (→ legacy pet, pre-M5 rules).
                     *
                     * `features` (M5-R02 / M5-R03): the app features stored for the new pet (behaviour_events, training, species_cat).
                     * `species` (M5-R06-01): dog | cat.
                     *
                     * @var array{breed: 'mutt'|'border_collie'|'labrador_retriever'|'golden_retriever'|'french_bulldog'|'german_shepherd'|'cavalier_king_charles_spaniel'|'beagle'|'standard_poodle'|'dachshund'|'australian_shepherd'|'havanese'|'west_highland_white_terrier'|'bernese_mountain_dog'|'siberian_husky'|'rottweiler'|'bulldog'|'german_shorthaired_pointer'|'yorkshire_terrier'|'cane_corso'|'pembroke_welsh_corgi'|'dobermann'|'boxer'|'miniature_schnauzer'|'shih_tzu'|'great_dane'|'pomeranian'|'boston_terrier'|'miniature_american_shepherd'|'chihuahua'|'english_springer_spaniel'|'shetland_sheepdog'|'brittany'|'american_cocker_spaniel'|'belgian_malinois'|'basset_hound'|'hungarian_vizsla'|'english_cocker_spaniel'|'maltese'|'pug'|'rough_collie'|'mastiff'|'shiba_inu'|'rhodesian_ridgeback'|'papillon'|'portuguese_water_dog'|'bichon_frise'|'newfoundland'|'dalmatian'|'australian_cattle_dog'|'whippet'|'wirehaired_pointing_griffon'|'chesapeake_bay_retriever'|'samoyed'|'scottish_terrier'|'weimaraner'|'italian_greyhound'|'giant_schnauzer'|'bloodhound'|'akita'|'cardigan_welsh_corgi'|'german_wirehaired_pointer'|'saint_bernard'|'staffordshire_bull_terrier'|'airedale_terrier'|'russell_terrier'|'bullmastiff'|'chinese_crested'|'nova_scotia_duck_tolling_retriever'|'cairn_terrier'|'bull_terrier'|'miniature_pinscher'|'pyrenean_mountain_dog'|'soft_coated_wheaten_terrier'|'irish_wolfhound'|'american_staffordshire_terrier'|'lagotto_romagnolo'|'alaskan_malamute'|'basenji'|'rat_terrier'|'greater_swiss_mountain_dog'|'shar_pei'|'brussels_griffon'|'irish_setter'|'anatolian_shepherd_dog'|'pekingese'|'chow_chow'|'old_english_sheepdog'|'keeshond'|'standard_schnauzer'|'coton_de_tulear'|'english_setter'|'lhasa_apso'|'dogue_de_bordeaux'|'flat_coated_retriever'|'border_terrier'|'leonberger'|'beauceron'|'bouvier_des_flandres'|'borzoi'|'japanese_chin'|'norwich_terrier'|'miniature_bull_terrier'|'schipperke'|'belgian_tervuren'|'toy_fox_terrier'|'gordon_setter'|'afghan_hound'|'australian_silky_terrier'|'parson_russell_terrier'|'wire_fox_terrier'|'manchester_terrier'|'tibetan_terrier'|'greyhound'|'xoloitzcuintli'|'spinone_italiano'|'pointer'|'mudi'|'welsh_terrier'|'norwegian_elkhound'|'american_hairless_terrier'|'tibetan_spaniel'|'black_russian_terrier'|'neapolitan_mastiff'|'finnish_lapphund'|'norfolk_terrier'|'belgian_sheepdog'|'bracco_italiano'|'german_pinscher'|'bedlington_terrier'|'kerry_blue_terrier'|'irish_terrier'|'bluetick_coonhound'|'welsh_springer_spaniel'|'smooth_fox_terrier'|'bearded_collie'|'saluki'|'barbet'|'icelandic_sheepdog'|'domestic_cat'|'maine_coon'|'british_shorthair'|'ragdoll'|'siberian_cat'|'norwegian_forest_cat'|'bengal', origin: 'bought'|'adopted', age_stage: 'puppy'|'young'|'adult'|'senior', features: list<'behaviour_events'|'training'|'species_cat'>, species: 'dog'|'cat', colour: string|null}|null
                     */
                    'pet_profile' => $result['pet_profile'],
                    /**
                     * M3-11: the new pet's plan (mode new_pet; null for join / re-login).
                     * Request `plan` omitted (old app builds) → `challenge` for a paid breed, `free` for the mutt.
                     *
                     * @var 'free'|'challenge'|null
                     */
                    'plan' => $result['plan'],
                    /**
                     * Deprecated (M3-13, David 2026-10-08: no free trial any more): always
                     * null (a new challenge pet is payment_required from birth). Kept in the
                     * shape for old app builds.
                     *
                     * @var bool|null
                     */
                    'trial_available' => $result['trial_available'],
                ], 200);
            }

            $result = $this->pairingService->generatePin($request->user(), $request->joinPetId());
        } catch (FamilyException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'reason' => $e->reason,
            ], $e->status);
        }

        return response()->json([
            'pin' => $result['pin'],
            'expires_at' => $result['expires_at']->toIso8601String(),
            'expires_in_minutes' => PairingService::PIN_EXPIRY_MINUTES,
            'child_id' => null,
            // null = new pet; otherwise the pet the child will join.
            'pet_id' => $result['pet_id'],
            'mode' => $result['pet_id'] === null ? ChildPinLoginService::MODE_NEW_PET : ChildPinLoginService::MODE_JOIN_PET,
        ], 200, ['Deprecation' => 'true']);
    }

    /**
     * Pair a child using a parent's PIN. New-pet PIN: creates the child's
     * pet — unborn (`born_at` null) until POST /api/child/contract. Join PIN
     * (M2-01): the child becomes a caretaker of the existing pet
     * (`joined_existing` true); the pet is not re-born, but this child must
     * sign their own contract (`awaiting_contract` true for them).
     *
     * **Deprecated (M2-02):** only for children with an e-mail account; new
     * child profiles sign in with `POST /api/child/pin-login`.
     *
     * POST /api/child/pair
     */
    public function pairChild(PairChildRequest $request): JsonResponse
    {
        /** @var User $child */
        $child = $request->user();

        try {
            $result = $this->pairingService->pairChild($request->input('pin'), $child);

            /** @var Pet $pet */
            $pet = $result['pet']->refresh();

            return response()->json([
                'message' => 'Pairing successful. Pet session initialized.',
                'parent_id' => $result['parent']->id,
                'family_id' => $pet->family_id,
                'joined_existing' => $result['joined_existing'],
                'pet' => new PairedPetResource($pet, $child),
            ], 201);
        } catch (PairingException $e) {
            // One answer for every refusal (wrong / expired PIN, already
            // paired child, parent-side problems) — no oracle for PIN
            // guessing (PR #16 review). The reason is only logged.
            Log::info('Legacy child pairing refused', ['child_id' => $child->id, 'reason' => $e->getMessage()]);

            return response()->json([
                'message' => self::PAIR_REFUSED_MESSAGE,
                'reason' => 'pairing_refused',
            ], 422);
        }
    }
}
