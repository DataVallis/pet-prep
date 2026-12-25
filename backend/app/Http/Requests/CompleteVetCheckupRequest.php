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
        foreach (VetCheckupService::STEPS as $key => $step) {
            $rules['answers.'.$key] = ['required', 'string', Rule::in($step['options'])];
        }

        return $rules;
    }
}
