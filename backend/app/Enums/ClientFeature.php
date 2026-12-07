<?php

namespace App\Enums;

use App\Http\Middleware\RecordClientFeatures;
use Illuminate\Http\Request;

/**
 * Features an app build can show, sent as `features` with POST
 * /api/parent/generate-pin (parent device) and POST /api/child/pin-login
 * (child device) — M5-R02, PR #42 review, orchestrator decision 2026-10-06.
 * A game rule that needs UI an older build lacks is switched on for a NEW
 * pet only when BOTH devices declared it, so neither an old parent nor an
 * old child app ever gets a dog whose events it cannot show / resolve.
 * Unknown values are ignored (forward compatible).
 */
enum ClientFeature: string
{
    /**
     * Puppy accidents + "Pelji ven", chewing + "Pospravi in daj igračo"
     * → `pets.behaviour_events_enabled`.
     */
    case BehaviourEvents = 'behaviour_events';

    /**
     * Training mini-game (M5-R03): POST /api/child/pet/training/start|finish,
     * the `training` payload → `pets.training_enabled`.
     */
    case Training = 'training';

    /**
     * Cats (M5-R06-01, plan T4): the build can show a cat (species step,
     * cat HUD). Unlike the features above it does not switch a game rule on
     * for a pet — it GATES cats: the parent needs it to see / choose a cat
     * (`GET /api/breeds`, `generate-pin`), the child to sign in to a cat
     * (`pin-login` → 422 `app_update_required`). A NEW cat also needs the
     * cats switch (/admin → Funkcije, M5-R06-09; SpeciesAvailability).
     */
    case SpeciesCat = 'species_cat';

    /**
     * Dog grooming (M5-R13, David 2026-10-12 "kot pri mački"): the "Počeši"
     * chip + brushing mini-game for a dog, POST /api/child/pet/grooming/*
     * → `pets.grooming_enabled` (a NEW profiled dog, both devices). Cats do
     * not need it (their brushing came with the cat UI, `species_cat`).
     */
    case DogGrooming = 'dog_grooming';

    /**
     * Puppy socialisation (M5-R17, David 2026-10-12): the weekly "Nova
     * izkušnja" card, POST /api/child/pet/socialisation → `pets.socialisation_enabled`
     * (a NEW profiled dog, both devices), so an older app never shows missed weeks
     * it could not do.
     */
    case Socialisation = 'socialisation';

    /**
     * Breed care tasks (M5-R14 / R15 / R18 / R19 / R20, David 2026-10-24): the
     * child's care mini-games (teeth, folds, ears, nails — POST
     * /api/child/pet/care-task/start|finish), the parent's groomer / bath reminders
     * (POST /api/parent/pets/{pet}/care-reminders) and the summer heat warning
     * before a walk → `pets.care_tasks_enabled` (a NEW profiled dog, both devices).
     * An EXISTING dog is switched on from the next family-local midnight once every
     * caretaker child's and a parent's app send it in `X-PetPrep-Features`
     * (CareTaskActivationService, David 2026-10-24).
     */
    case CareTasks = 'care_tasks';

    /**
     * M6-U02 (FREE_PET_UPGRADE_SPEC U4 / K3 / §5.6, David 2026-11-10): the parent's build
     * can offer the 12-week challenge with the species' FREE breed (»mešanček + izziv«,
     * domestic cat likewise). Like `species_cat` it GATES a choice instead of switching a
     * game rule on: only the PARENT's generate-pin `features` (and the catalogue query
     * `features[]`) count — the child's device is irrelevant (every build shows the payment
     * lock). Without it (old builds) M5-F03 stays exactly as before: an explicit
     * `plan: challenge` with a free breed → 422 `challenge_requires_paid_breed`, and a stored
     * challenge + free breed silently becomes the free plan.
     */
    case FreeBreedChallenge = 'free_breed_challenge';

    /**
     * M6-T01 (TRIAL_SPEC, David 2026-12-07): the parent's build offers the 7-day trial
     * instead of the free mutt — every new pet (any breed, the mutt / domestic cat too) is
     * a challenge; the family's first one gets 7 days free from its birth (T3, T5), then
     * waits for a purchase. Only puppies / kittens (T14). Like `free_breed_challenge` it is
     * read from the PARENT's generate-pin `features` only. Without it (old builds) nothing
     * changes: the free mutt stays.
     */
    case Trial = 'trial_v1';

    /**
     * M2-10b (2026-12-06): the build can type a 6-digit e-mail code (»Potrdite e-pošto« card,
     * »Ste pozabili geslo?«). Sent in `X-PetPrep-Features` on POST /api/register: only then the
     * sign-up queues the confirmation e-mail — an older build has nowhere to enter the code (the
     * parent can still ask for one later with a newer build).
     */
    case EmailCodes = 'email_codes';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $f) => $f->value, self::cases());
    }

    /**
     * The known values of a client's list, deduplicated, in case order.
     * Unknown values (a newer app build) are dropped — forward compatible.
     *
     * @param  array<mixed>  $features
     * @return list<string>
     */
    public static function known(array $features): array
    {
        return array_values(array_filter(self::values(), fn (string $v) => in_array($v, $features, true)));
    }

    /** Did this request's app build declare the feature in `X-PetPrep-Features`? */
    public function declaredBy(Request $request): bool
    {
        $header = $request->headers->get(RecordClientFeatures::HEADER);
        if (! is_string($header) || strlen($header) > 1024) {
            return false;
        }

        return in_array($this->value, array_map('trim', explode(',', $header)), true);
    }
}
