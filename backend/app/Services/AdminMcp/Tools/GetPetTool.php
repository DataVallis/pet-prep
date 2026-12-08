<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\Pet;
use App\Models\PetMedia;
use App\Services\AdminMcp\ToolFailure;
use Illuminate\Support\Facades\DB;

/** One pet in full: game state, plan / payment, media counts and recent activity. */
class GetPetTool extends BaseTool
{
    public function name(): string
    {
        return 'get_pet';
    }

    public function title(): string
    {
        return 'Get pet';
    }

    public function description(): string
    {
        return 'One pet by id: needs levels (hunger, thirst, energy, hygiene), state, escalation, illness, life stage, plan / trial / payment lock, feature switches, routine ledger, its AI media by status and kind (with the latest failures), and the most recent activity log entries (type, value, actor role, time).';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'id' => ['type' => 'integer', 'description' => 'Pet id'],
            'activity' => self::intProp('How many recent activity entries', 30, 0, 200),
        ], ['id']);
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'activity' => ['sometimes', 'integer', 'min:0', 'max:200'],
        ];
    }

    public function handle(array $args): array
    {
        $pet = Pet::query()->find((int) $args['id']);
        if ($pet === null) {
            throw new ToolFailure("Pet {$args['id']} not found.");
        }

        $media = PetMedia::query()->where('pet_id', $pet->id)
            ->selectRaw('kind, status, COUNT(*) AS n')
            ->groupBy('kind', 'status')
            ->get()
            ->map(fn ($r): array => ['kind' => $r->kind, 'status' => $r->status, 'count' => (int) $r->getAttribute('n')])
            ->all();

        $failures = PetMedia::query()->where('pet_id', $pet->id)->where('status', PetMedia::STATUS_FAILED)
            ->orderByDesc('updated_at')->limit(10)->get()
            ->map(fn (PetMedia $m): array => AiMediaTool::row($m, 'pet_media'))->all();

        $activity = DB::table('activities_log')
            ->leftJoin('users', 'users.id', '=', 'activities_log.actor_user_id')
            ->where('activities_log.pet_id', $pet->id)
            ->orderByDesc('activities_log.id')
            ->limit(self::int($args, 'activity', 30))
            ->get(['activities_log.activity_type', 'activities_log.value', 'activities_log.created_at', 'users.role as actor_role'])
            ->map(fn ($r): array => [
                'type' => $r->activity_type,
                'value' => $r->value,
                'actor_role' => $r->actor_role,
                'at' => self::iso($r->created_at),
            ])->all();

        return PetFacts::detail($pet) + [
            'media_by_kind_status' => $media,
            'media_latest_failures' => $failures,
            'recent_activity' => $activity,
            'admin_url' => url('/admin/pets/'.$pet->id),
        ];
    }
}
