<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\Pet;

/** What the admin MCP says about a pet (the pet's name is the parent's label, not a child's data). */
final class PetFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Pet $pet): array
    {
        return [
            'id' => $pet->id,
            'family_id' => $pet->family_id,
            'name' => $pet->name,
            'species' => Facts::value($pet->species),
            'breed' => Facts::value($pet->breed_type),
            'life_stage' => Facts::value($pet->life_stage),
            'plan' => Facts::value($pet->plan),
            'is_active' => $pet->is_active,
            'is_game_over' => $pet->is_game_over,
            'born_at' => Facts::value($pet->born_at),
            'created_at' => Facts::value($pet->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Pet $pet): array
    {
        $fields = [
            'pet_state', 'origin', 'arrival_age_months', 'escalation_level', 'is_hard_stopped', 'certificate_eligible',
            'hunger_level', 'thirst_level', 'energy_level', 'hygiene_level',
            'hunger_zero_since', 'thirst_zero_since', 'energy_zero_since', 'hygiene_zero_since',
            'illness_until', 'walk_illness_due_at', 'daily_step_count', 'last_step_sync_at', 'last_decay_at',
            'trial_ends_at', 'challenge_paid_at', 'challenge_paid_source', 'payment_locked_at',
            'pet_look_id', 'state_media_version', 'media_status', 'media_error',
            'behaviour_events_enabled', 'training_enabled', 'grooming_enabled', 'socialisation_enabled', 'care_tasks_enabled',
            'routines_closed_through', 'routines_next_close_at', 'user_id',
        ];

        $detail = self::summary($pet);
        foreach ($fields as $field) {
            $detail[$field] = Facts::value($pet->getAttribute($field));
        }
        $detail['effective_timezone'] = $pet->effectiveTimezone();

        return $detail;
    }
}
