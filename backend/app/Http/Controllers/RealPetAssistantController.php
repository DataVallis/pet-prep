<?php

namespace App\Http\Controllers;

use App\Exceptions\RealPetException;
use App\Http\Requests\AskRealPetAssistantRequest;
use App\Http\Requests\RealPetAssistantConsentRequest;
use App\Models\Family;
use App\Models\RealPet;
use App\Models\User;
use App\Services\FamilyService;
use App\Services\RealPet\Assistant\AssistantService;
use App\Services\RealPet\RealPetAccess;
use App\Services\RealPet\RealPetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AI assistant of the family's real pet, chat (M6-A01, PHASE2_SPEC §7). Parents only. Off for the
 * family → 403 `assistant_unavailable`; another family's pet → 404 `not_found`. Withdrawing the
 * consent and deleting the chat always work (switch off or subscription lapsed too).
 */
class RealPetAssistantController extends Controller
{
    public function __construct(
        private readonly AssistantService $assistant,
        private readonly RealPetService $realPets,
        private readonly RealPetAccess $access,
    ) {}

    /**
     * The chat, the parent's consent and the month's quota. Poll it while the last message is
     * `pending`. `source: rule` = the fixed emergency answer.
     *
     * GET /api/parent/real-pets/{realPet}/assistant
     */
    public function show(Request $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, fn (RealPet $pet, User $parent): JsonResponse => $this->chat($pet, $parent));
    }

    /**
     * Ask. 403 `assistant_consent_required`, `real_pet_subscription_required`; 422
     * `assistant_answer_pending`, `assistant_quota_reached`.
     *
     * POST /api/parent/real-pets/{realPet}/assistant/messages
     */
    public function ask(AskRealPetAssistantRequest $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet, User $parent) use ($request): JsonResponse {
            if (! $this->access->canWrite($pet->family)) {
                return RealPetController::subscriptionRequired($this->access->state($pet->family));
            }
            try {
                $this->assistant->ask($pet, $parent, trim((string) $request->validated('text')), $request->boolean('not_emergency'), app()->getLocale());
            } catch (RealPetException $e) {
                return response()->json($e->body(), $e->status);
            }

            return $this->chat($pet, $parent, 201);
        });
    }

    /**
     * Delete the pet's whole chat (cannot be undone; the month's quota is not refilled).
     *
     * DELETE /api/parent/real-pets/{realPet}/assistant/messages
     */
    public function clear(Request $request, string $realPet): JsonResponse
    {
        return $this->withPet($request, $realPet, function (RealPet $pet): JsonResponse {
            $this->assistant->clear($pet);

            return response()->json(['deleted' => true]);
        }, always: true);
    }

    /**
     * The parent agrees that the pet's record and the questions go to the AI provider. `version` =
     * the text they saw (`consent.version` of the chat); another one → 422 `assistant_consent_outdated`.
     *
     * POST /api/parent/real-pet-assistant/consent
     */
    public function consent(RealPetAssistantConsentRequest $request): JsonResponse
    {
        $parent = $this->parent($request);
        if ($parent === null) {
            return self::parentsOnly();
        }
        if (! $this->assistant->enabledFor($this->family($parent))) {
            return self::unavailable();
        }
        try {
            $this->assistant->giveConsent($parent, (string) $request->validated('version'));
        } catch (RealPetException $e) {
            return response()->json($e->body(), $e->status);
        }

        return response()->json(['accepted' => true, 'version' => AssistantService::CONSENT_VERSION]);
    }

    /** DELETE /api/parent/real-pet-assistant/consent */
    public function withdraw(Request $request): JsonResponse
    {
        $parent = $this->parent($request);
        if ($parent === null) {
            return self::parentsOnly();
        }
        $this->assistant->withdrawConsent($parent);

        return response()->json(['accepted' => false, 'version' => AssistantService::CONSENT_VERSION]);
    }

    private function chat(RealPet $pet, User $parent, int $status = 200): JsonResponse
    {
        return response()->json($this->assistant->payload($pet, $parent), $status);
    }

    /**
     * @param  callable(RealPet, User): JsonResponse  $action
     */
    private function withPet(Request $request, string $realPet, callable $action, bool $always = false): JsonResponse
    {
        $parent = $this->parent($request);
        if ($parent === null) {
            return self::parentsOnly();
        }
        $family = $this->family($parent);
        if (! $always && ! $this->assistant->enabledFor($family)) {
            return self::unavailable();
        }
        $pet = $family === null ? null : $this->realPets->findPet($family, $realPet);

        return $pet === null
            ? response()->json(['message' => 'Not found in your family.', 'reason' => 'not_found'], 404)
            : $action($pet, $parent);
    }

    private function parent(Request $request): ?User
    {
        /** @var User|null $user */
        $user = $request->user();

        return $user !== null && $user->isParent() ? $user : null;
    }

    private function family(User $parent): ?Family
    {
        return app(FamilyService::class)->familyOf($parent);
    }

    private static function parentsOnly(): JsonResponse
    {
        return response()->json(['message' => 'Parents only.', 'reason' => 'forbidden'], 403);
    }

    private static function unavailable(): JsonResponse
    {
        return response()->json(['message' => 'The AI assistant is not available for your family yet.', 'reason' => 'assistant_unavailable'], 403);
    }
}
