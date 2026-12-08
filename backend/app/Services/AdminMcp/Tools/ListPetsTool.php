<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\Pet;

/** Pets, newest first, with simple filters. */
class ListPetsTool extends BaseTool
{
    public function name(): string
    {
        return 'list_pets';
    }

    public function title(): string
    {
        return 'List pets';
    }

    public function description(): string
    {
        return 'Pets, newest first: id, family, name (the parent\'s label), species, breed, life stage, plan, active / game over, born. Filters: family, breed, species, status, media problems. Use get_pet for the full state.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'family_id' => ['type' => 'integer'],
            'breed' => ['type' => 'string', 'description' => 'Breed key, e.g. labrador_retriever, mutt'],
            'species' => ['type' => 'string', 'enum' => ['dog', 'cat']],
            'status' => ['type' => 'string', 'enum' => ['any', 'active', 'game_over', 'inactive', 'unborn'], 'default' => 'any'],
            'media_failed' => ['type' => 'boolean', 'description' => 'Only pets whose media_status is failed'],
            'limit' => self::intProp('Maximum rows', 25, 1, 100),
        ]);
    }

    public function rules(): array
    {
        return [
            'family_id' => ['sometimes', 'integer', 'min:1'],
            'breed' => ['sometimes', 'string', 'max:80'],
            'species' => ['sometimes', 'in:dog,cat'],
            'status' => ['sometimes', 'in:any,active,game_over,inactive,unborn'],
            'media_failed' => ['sometimes', 'boolean'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function handle(array $args): array
    {
        $query = Pet::query()->orderByDesc('id');
        foreach (['family_id' => 'family_id', 'breed' => 'breed_type', 'species' => 'species'] as $arg => $column) {
            if (isset($args[$arg])) {
                $query->where($column, $args[$arg]);
            }
        }
        match ($args['status'] ?? 'any') {
            'active' => $query->where('is_active', true)->where('is_game_over', false),
            'game_over' => $query->where('is_game_over', true),
            'inactive' => $query->where('is_active', false),
            'unborn' => $query->whereNull('born_at'),
            default => null,
        };
        if (($args['media_failed'] ?? false) === true) {
            $query->where('media_status', 'failed');
        }

        $total = (clone $query)->count();

        return [
            'total_matching' => $total,
            'pets' => $query->limit(self::int($args, 'limit', 25))->get()->map(fn (Pet $p): array => PetFacts::summary($p))->all(),
        ];
    }
}
