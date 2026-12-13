<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/real-pets (M6-P02 »Moj pravi ljubljenček«): add the family's real pet.
 * Dates are Y-m-d, from 2000-01-01 to today in the family zone (422 `invalid_date`).
 */
class StoreRealPetRequest extends FormRequest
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
            'species' => ['required', 'string', 'in:dog,cat'],
            'name' => ['required', 'string', 'min:1', 'max:40'],
            'breed_slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'breed_name' => ['nullable', 'string', 'max:60'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'sex' => ['nullable', 'string', 'in:male,female'],
            'arrived_on' => ['nullable', 'date_format:Y-m-d'],
            // The virtual pet whose certificate led here (»Dobili smo …«); must be in the family.
            'from_pet_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
