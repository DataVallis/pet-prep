<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\AiSpendLedger;
use App\Models\ItemMedia;
use App\Models\PetMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** AI media (pet_media + item_media) status, stuck / failed rows and AI spend. */
class AiMediaTool extends BaseTool
{
    public function name(): string
    {
        return 'ai_media';
    }

    public function title(): string
    {
        return 'AI media and AI spend';
    }

    public function description(): string
    {
        return 'AI-generated media (fal.ai): pet_media (pet / shared-look pictures and clips) and item_media (»Želje« items) counted by status, rows stuck in pending / running longer than `stuck_hours`, the latest failures with their error, clips waiting for review, and AI spend this month (and today) by purpose from the spend ledger.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'failures' => self::intProp('How many latest failed rows per table', 15, 0, 100),
            'stuck_hours' => self::intProp('A pending / running row older than this many hours counts as stuck', 2, 1, 720),
            'pet_id' => ['type' => 'integer', 'description' => 'Only rows of this pet'],
        ]);
    }

    public function rules(): array
    {
        return [
            'failures' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stuck_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'pet_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function handle(array $args): array
    {
        $petId = isset($args['pet_id']) ? (int) $args['pet_id'] : null;
        $stuckBefore = Carbon::now()->subHours(self::int($args, 'stuck_hours', 2));
        $failures = self::int($args, 'failures', 15);

        $tables = [];
        foreach (['pet_media' => PetMedia::class, 'item_media' => ItemMedia::class] as $table => $model) {
            $base = fn () => $model::query()->when($petId !== null, fn ($q) => $q->where('pet_id', $petId));

            $stuck = $base()->whereIn('status', ['pending', 'running'])->where('updated_at', '<', $stuckBefore);
            $tables[$table] = [
                'by_status' => $base()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all(),
                'failed_last_24h' => $base()->where('status', 'failed')->where('updated_at', '>=', Carbon::now()->subDay())->count(),
                'stuck_count' => (clone $stuck)->count(),
                'stuck' => $stuck->orderBy('updated_at')->limit(20)->get()->map(fn (Model $m): array => self::row($m, $table))->all(),
                'latest_failures' => $failures === 0 ? [] : $base()->where('status', 'failed')->orderByDesc('updated_at')->limit($failures)->get()
                    ->map(fn (Model $m): array => self::row($m, $table))->all(),
            ];
        }
        $tables['pet_media']['needs_review'] = PetMedia::query()->withheldByQuality()
            ->when($petId !== null, fn ($q) => $q->where('pet_id', $petId))->count();

        $monthStart = Carbon::now('Europe/Ljubljana')->startOfMonth()->utc();
        $dayStart = Carbon::now('Europe/Ljubljana')->startOfDay()->utc();
        $spend = fn (Carbon $since) => AiSpendLedger::query()->counted()
            ->where('created_at', '>=', $since)
            ->selectRaw('purpose, COUNT(*) AS calls, SUM(cost_usd) AS usd')
            ->groupBy('purpose')->orderByDesc('usd')->get()
            ->map(fn ($r): array => ['purpose' => $r->purpose, 'calls' => (int) $r->getAttribute('calls'), 'usd' => round((float) $r->getAttribute('usd'), 2)])
            ->all();

        return $tables + [
            'ai_spend_estimated_usd' => [
                'note' => 'Estimated cost of reserved + committed fal.ai calls (AiSpendGuard); budget days / months on Europe/Ljubljana.',
                'this_month' => $spend($monthStart),
                'today' => $spend($dayStart),
            ],
            'admin_urls' => [
                'item_media' => url('/admin/item-media'),
                'ai_budget' => url('/admin/ai-budget'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Model $media, string $table): array
    {
        return [
            'table' => $table,
            'id' => $media->getKey(),
            'pet_id' => $media->getAttribute('pet_id'),
            'pet_look_id' => $media->getAttribute('pet_look_id'),
            'item_key' => $media->getAttribute('item_key'),
            'kind' => $media->getAttribute('kind'),
            'state' => $media->getAttribute('state'),
            'life_stage' => $media->getAttribute('life_stage'),
            'status' => $media->getAttribute('status'),
            'attempts' => $media->getAttribute('attempts'),
            'quality' => $media->getAttribute('quality'),
            'error_reason' => $media->getAttribute('error_reason'),
            'error' => self::cut(self::redact((string) $media->getAttribute('error')), 500),
            'request_id' => $media->getAttribute('request_id'),
            'cost_usd' => $media->getAttribute('cost_usd'),
            'updated_at' => self::iso($media->getAttribute('updated_at')),
        ];
    }
}
