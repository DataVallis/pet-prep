<?php

namespace App\Http\Requests;

/**
 * M2-07: POST /api/parent/children/{child}/new-pet — the child's new pet after game
 * over. Same body as generate-pin's new-pet / join choice (species, breed, colour,
 * origin, age_stage, features, plan — or pet_id to join an active pet of the family),
 * without `child_id` (the route names the child).
 */
class StartNewPetRequest extends GeneratePinRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['child_id']);

        foreach ($rules as $key => $list) {
            $rules[$key] = array_values(array_filter(
                $list,
                fn ($rule) => ! (is_string($rule) && str_starts_with($rule, 'prohibited_if:child_id')),
            ));
        }

        return $rules;
    }

    public function childId(): ?int
    {
        return null;
    }
}
