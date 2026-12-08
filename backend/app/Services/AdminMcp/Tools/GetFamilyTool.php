<?php

namespace App\Services\AdminMcp\Tools;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Pet;
use App\Services\AdminMcp\ToolFailure;
use App\Support\FamilyLocation;

/** One family: members (by id only), pets and credits. */
class GetFamilyTool extends BaseTool
{
    public function name(): string
    {
        return 'get_family';
    }

    public function title(): string
    {
        return 'Get family';
    }

    public function description(): string
    {
        return 'One family by id: time zone / country, internal flag, members by id only (parents: id, verified, sign-in providers, created, last app use; children: id, created, last app use — no names or e-mails), pets (id, name, species, breed, life stage, plan, active / game over, born) and challenge credits.';
    }

    public function inputSchema(): array
    {
        return self::schema(['id' => ['type' => 'integer', 'description' => 'Family id']], ['id']);
    }

    public function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1']];
    }

    public function handle(array $args): array
    {
        $family = Family::query()->with(['members.user', 'pets', 'challengeCredits'])->find((int) $args['id']);
        if ($family === null) {
            throw new ToolFailure("Family {$args['id']} not found.");
        }

        return [
            'id' => $family->id,
            'created_at' => self::iso($family->created_at),
            'timezone' => $family->timezone,
            'country' => FamilyLocation::countryCode($family->timezone),
            'is_internal_flag' => $family->is_internal,
            'counted_in_investor_stats' => Family::query()->counted()->whereKey($family->id)->exists(),
            'members' => $family->members->map(fn (FamilyMember $m): array => UserFacts::of($m->user, $m->role === FamilyRole::Child))->values()->all(),
            'pets' => $family->pets->map(fn (Pet $p): array => PetFacts::summary($p))->values()->all(),
            'challenge_credits' => $family->challengeCredits->map(fn ($c): array => [
                'id' => $c->id,
                'source' => $c->getAttribute('source'),
                'product_id' => $c->getAttribute('product_id'),
                'store' => $c->getAttribute('store'),
                'environment' => $c->getAttribute('environment'),
                'pet_id' => $c->getAttribute('pet_id'),
                'purchased_at' => self::iso($c->getAttribute('purchased_at')),
                'revoked_at' => self::iso($c->getAttribute('revoked_at')),
            ])->values()->all(),
            'admin_url' => url('/admin/families/'.$family->id),
        ];
    }
}
