<?php

namespace App\Services\AdminMcp\Tools;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Support\FamilyLocation;

/** Families, newest first, with member and pet counts (no names). */
class ListFamiliesTool extends BaseTool
{
    public function name(): string
    {
        return 'list_families';
    }

    public function title(): string
    {
        return 'List families';
    }

    public function description(): string
    {
        return 'Families, newest first: id, created_at, time zone and the country derived from it, internal / test flag, number of parents, children and pets (active), and whether it has a paid challenge credit. No names. Use get_family for one family.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'internal' => ['type' => 'string', 'enum' => ['any', 'real', 'internal'], 'default' => 'any', 'description' => 'real = counted in investor numbers'],
            'created_since_days' => self::intProp('Only families created in this many days (0 = all)', 0, 0, 3650),
            'limit' => self::intProp('Maximum rows', 25, 1, 100),
        ]);
    }

    public function rules(): array
    {
        return [
            'internal' => ['sometimes', 'in:any,real,internal'],
            'created_since_days' => ['sometimes', 'integer', 'min:0', 'max:3650'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function handle(array $args): array
    {
        $query = Family::query()
            ->withCount([
                'members as parents_count' => fn ($q) => $q->where('role', FamilyRole::Parent->value),
                'members as children_count' => fn ($q) => $q->where('role', FamilyRole::Child->value),
                'pets',
                'pets as active_pets_count' => fn ($q) => $q->where('is_active', true)->where('is_game_over', false),
                'challengeCredits as paid_credits_count' => fn ($q) => $q->whereNull('revoked_at'),
            ])
            ->orderByDesc('id');

        $mode = $args['internal'] ?? 'any';
        if ($mode === 'real') {
            $query->counted();
        } elseif ($mode === 'internal') {
            $real = Family::query()->counted()->select('families.id');
            $query->whereNotIn('families.id', $real);
        }
        $days = self::int($args, 'created_since_days', 0);
        if ($days > 0) {
            $query->where('created_at', '>=', now()->subDays($days));
        }

        $total = (clone $query)->count();

        return [
            'total_matching' => $total,
            'families' => $query->limit(self::int($args, 'limit', 25))->get()->map(fn (Family $f): array => [
                'id' => $f->id,
                'created_at' => self::iso($f->created_at),
                'timezone' => $f->timezone,
                'country' => FamilyLocation::countryCode($f->timezone),
                'is_internal_flag' => $f->is_internal,
                'parents' => (int) $f->getAttribute('parents_count'),
                'children' => (int) $f->getAttribute('children_count'),
                'pets' => (int) $f->getAttribute('pets_count'),
                'active_pets' => (int) $f->getAttribute('active_pets_count'),
                'paid_credits' => (int) $f->getAttribute('paid_credits_count'),
            ])->all(),
        ];
    }
}
