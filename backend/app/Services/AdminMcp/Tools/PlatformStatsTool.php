<?php

namespace App\Services\AdminMcp\Tools;

use App\Enums\UserRole;
use App\Models\Family;
use App\Models\Pet;
use App\Models\User;
use App\Services\Admin\InvestorMetrics;
use Illuminate\Support\Carbon;

/** Headline numbers: everything in the database plus the investor numbers (real families only). */
class PlatformStatsTool extends BaseTool
{
    public function __construct(private readonly InvestorMetrics $metrics) {}

    public function name(): string
    {
        return 'platform_stats';
    }

    public function title(): string
    {
        return 'Platform and investor numbers';
    }

    public function description(): string
    {
        return 'Headline numbers. `all` counts everything in the database (test families included); `investor` is /admin/investor-stats — only real families (not marked internal / test, no superadmin member): families, parents, children, pets, active families 7/30 d, DAU / WAU / MAU of children, care actions, paid challenges, certificates, countries. Optionally the countries and breeds breakdown.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'breakdowns' => ['type' => 'boolean', 'default' => false, 'description' => 'Also return countries and breeds of real families'],
        ]);
    }

    public function rules(): array
    {
        return ['breakdowns' => ['sometimes', 'boolean']];
    }

    public function handle(array $args): array
    {
        $now = Carbon::now();
        $data = [
            'all' => [
                'families' => Family::query()->count(),
                'families_internal_flag' => Family::query()->where('is_internal', true)->count(),
                'families_new_24h' => Family::query()->where('created_at', '>=', $now->copy()->subDay())->count(),
                'families_new_7d' => Family::query()->where('created_at', '>=', $now->copy()->subDays(7))->count(),
                'parents' => User::query()->where('role', UserRole::Parent->value)->where('is_superadmin', false)->count(),
                'children' => User::query()->where('role', UserRole::Child->value)->count(),
                'superadmins' => User::query()->where('is_superadmin', true)->count(),
                'pets' => Pet::query()->count(),
                'pets_active' => Pet::query()->where('is_active', true)->where('is_game_over', false)->count(),
                'pets_game_over' => Pet::query()->where('is_game_over', true)->count(),
            ],
            'investor' => $this->metrics->totals(),
            'investor_definitions' => 'Real families only (Family::counted). Active child = did a care action. Days on Europe/Ljubljana.',
        ];

        if (($args['breakdowns'] ?? false) === true) {
            $data['countries'] = $this->metrics->countries();
            $data['breeds'] = $this->metrics->breeds();
        }

        return $data;
    }
}
