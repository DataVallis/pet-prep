<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PATCH /api/parent/real-pets/{realPet} (M6-P02): change the profile; only the sent fields
 * change, `null` clears an optional one. The species cannot change. `reminders_enabled`
 * (M6-P04) switches the parents' push reminders for this pet.
 */
class UpdateRealPetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isParent() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:1', 'max:40'],
            'breed_slug' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'breed_name' => ['sometimes', 'nullable', 'string', 'max:60'],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'sex' => ['sometimes', 'nullable', 'string', 'in:male,female'],
            'arrived_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            // M6-P04: the parents' push reminders for this pet (health due today, streak).
            'reminders_enabled' => ['sometimes', 'boolean'],
            // M6-A01: the pet's own vet (the assistant's emergency answer names it).
            'vet_name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'vet_phone' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^\+?[0-9][0-9 ()\/.-]{4,}$/'],
        ];
    }
}
