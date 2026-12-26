<?php

namespace App\Http\Requests;

use App\Models\Pet;
use App\Services\VetCheckupService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /api/child/pet/vet-checkup (M6-C05): the packed bag and one answer per step, all fixed keys. */
class CompleteVetCheckupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('useChildApi', Pet::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'packed' => ['present', 'array', 'max:'.count(VetCheckupService::BAG_OPTIONS)],
            'packed.*' => ['string', Rule::in(VetCheckupService::BAG_OPTIONS)],
            'answers' => ['required', 'array'],
        ];
        // Chapter 2 and chapter 3 (M6-C07b) have their own steps: each key is checked here, the
        // service refuses a set that is not the pet's chapter's (`wrong_steps`).
        foreach (VetCheckupService::allStepOptions() as $key => $options) {
            $rules['answers.'.$key] = ['sometimes', 'string', Rule::in($options)];
        }

        return $rules;
    }
}
