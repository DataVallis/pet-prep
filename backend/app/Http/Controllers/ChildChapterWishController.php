<?php

namespace App\Http\Controllers;

use App\Exceptions\ChapterException;
use App\Http\Controllers\Concerns\HandlesChildPet;
use App\Http\Requests\ChildPetRequest;
use App\Models\User;
use App\Services\ChapterWishService;
use Illuminate\Http\JsonResponse;

/**
 * M6-C03 (CHAPTERS_SPEC §2a): the child's card »Tvoj kuža je pripravljen na novo dogodivščino«
 * and the wish for the next chapter; M6-C07d `time_skip` for the chapter-3 moment. No price is ever sent to the child; no push to the child.
 */
class ChildChapterWishController extends Controller
{
    use HandlesChildPet;

    public function __construct(private readonly ChapterWishService $wishes) {}

    /**
     * The child's chapter card. `status`: `ask` = show the card (»Pošlji željo« / »Ne zdaj«),
     * `wished` = the wish is with the parents, `none` = show nothing. 404 `no_pet`.
     *
     * GET /api/child/pet/chapter-wish
     */
    public function show(ChildPetRequest $request): JsonResponse
    {
        $card = $this->wishes->childCard($this->childPet($request));

        return response()->json([
            /** @var 'ask'|'wished'|'none' */
            'status' => $card['status'],
            /** @var int|null */
            'chapter' => $card['chapter'],
            /** @var int|null */
            'weeks_total' => $card['weeks_total'],
            /**
             * M6-C07d: the chapter-3 time skip (»Minilo je nekaj let …«), shown once by the app.
             *
             * @var array{started_at: string}|null
             */
            'time_skip' => $card['time_skip'],
        ]);
    }

    /**
     * Send the wish to the parents (one push to them). A repeat answers `already_sent`.
     * 422 `not_available` = the card is not showing.
     *
     * POST /api/child/pet/chapter-wish
     */
    public function send(ChildPetRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        /** @var User $child */
        $child = $request->user();

        try {
            $result = $this->wishes->send($pet, $child);
        } catch (ChapterException $e) {
            return response()->json($e->body(), $e->status);
        }
        $card = $this->wishes->childCard($pet->fresh() ?? $pet);

        return response()->json([
            /** @var 'sent'|'already_sent' */
            'result' => $result,
            /** @var 'ask'|'wished'|'none' */
            'status' => $card['status'],
            /** @var int|null */
            'chapter' => $card['chapter'],
            /** @var int|null */
            'weeks_total' => $card['weeks_total'],
        ]);
    }

    /**
     * »Ne zdaj«: the card hides for 30 days.
     *
     * POST /api/child/pet/chapter-wish/dismiss
     */
    public function dismiss(ChildPetRequest $request): JsonResponse
    {
        $pet = $this->childPet($request);
        $this->wishes->dismiss($pet);
        $card = $this->wishes->childCard($pet->fresh() ?? $pet);

        return response()->json([
            /** @var 'ask'|'wished'|'none' */
            'status' => $card['status'],
            /** @var int|null */
            'chapter' => $card['chapter'],
            /** @var int|null */
            'weeks_total' => $card['weeks_total'],
        ]);
    }
}
