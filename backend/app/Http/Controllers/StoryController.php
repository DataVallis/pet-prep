<?php

namespace App\Http\Controllers;

use App\Exceptions\StoryException;
use App\Http\Requests\ChildPetRequest;
use App\Http\Requests\ChooseStoryPathRequest;
use App\Models\Pet;
use App\Models\User;
use App\Services\FamilyDashboardService;
use App\Services\FamilyService;
use App\Services\StoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The closing screen »Vajina zgodba« and the memories (M6-C08, CHAPTERS_SPEC §4a). The parent opens
 * the story and chooses the path; the child only looks. Another family's pet → 404 `pet_not_found`.
 */
class StoryController extends Controller
{
    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyDashboardService $dashboard,
        private readonly StoryService $stories,
    ) {}

    /**
     * The story of a pet: stored pictures and clips, finished chapters with their certificates,
     * walks (dog) or wand games (cat) and the days together. `story` is null unless `status` is
     * `available` or `finished` (in the memories). `unstarted_chapters` = chapters the family paid
     * for that can no longer be started with this pet once the story is finished.
     *
     * GET /api/parent/pets/{pet}/story
     */
    public function show(Request $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);

        return $target === null ? $this->notFound() : $this->body($target);
    }

    /**
     * The screen opened by itself after the last chapter; it will not do that again.
     *
     * POST /api/parent/pets/{pet}/story/opened
     */
    public function opened(Request $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null) {
            return $this->notFound();
        }

        return response()->json($this->stories->brief($this->stories->markOpened($target)));
    }

    /**
     * Choose the path: `real_pet` | `keep_practising` | `enough` (can be changed later) or
     * `finished` — final, needs `confirmed: true`: the pet moves to the memories and never comes
     * back; pictures, clips and certificates stay. 422 `not_available` (the chapter is not over for
     * every child, switch off …) / `confirmation_required`; 409 `story_finished`.
     *
     * PUT /api/parent/pets/{pet}/story
     */
    public function choose(ChooseStoryPathRequest $request, string $pet): JsonResponse
    {
        $target = $this->target($request, $pet);
        if ($target === null) {
            return $this->notFound();
        }
        /** @var User $parent */
        $parent = $request->user();

        try {
            $chosen = $this->stories->choose($target, $parent, $request->path(), $request->confirmed());
        } catch (StoryException $e) {
            return response()->json($e->body(), $e->status);
        }

        return $this->body($chosen);
    }

    /**
     * The child's stories: the pets in their memories and, once its chapter is over, the pet they
     * care for now. Empty list when there is none. Only the child's own certificates; no scores.
     *
     * GET /api/child/stories
     */
    public function child(ChildPetRequest $request): JsonResponse
    {
        /** @var User $child */
        $child = $request->user();

        return response()->json([
            /** @var list<array{pet: array{id: int, name: string|null, breed_type: string, species: 'dog'|'cat'}, in_memories: bool, finished_at: string|null, started_at: string|null, days: int, children_count: int, chapters: list<array{chapter: int, weeks_total: int, certificates: list<array{id: int, child_id: int|null, child_nickname: string|null, generated: bool, pdf_url: string|null}>}>, walks: int|null, games: int|null, growth: list<array{generation: int, life_stage: 'puppy'|'young'|'adult'|'senior'|null, age_months: int|null, taken_at: string|null, is_current: bool, image_url: string}>, media: array<string, mixed>, expires_at: string|null}> */
            'stories' => $this->stories->storiesOf($child),
        ]);
    }

    private function body(Pet $pet): JsonResponse
    {
        $brief = $this->stories->brief($pet);

        return response()->json([
            ...$brief,
            /** @var list<int> */
            'unstarted_chapters' => $this->stories->unstartedChapters($pet),
            'story' => in_array($brief['status'], ['available', 'finished'], true) ? $this->stories->story($pet) : null,
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'No such pet in your family.', 'reason' => 'pet_not_found'], 404);
    }

    private function target(Request $request, string $pet): ?Pet
    {
        /** @var User $parent */
        $parent = $request->user();
        $family = $this->families->familyOf($parent);
        $target = $family !== null ? $this->dashboard->targetPet($family, $pet) : null;

        return $target !== null && $parent->can('manage', $target) ? $target : null;
    }
}
