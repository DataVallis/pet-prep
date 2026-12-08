<?php

namespace App\Http\Requests;

use App\Enums\MedicineForm;
use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/child/pet/recovery/dose (M6-V01): the child gave the open dose.
 * `form` = the medicine the app showed (must match the open dose).
 */
class RecoveryDoseRequest extends FormRequest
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
        return [
            'form' => ['required', 'string', Rule::enum(MedicineForm::class)],
        ];
    }

    public function form(): string
    {
        return (string) $this->validated('form');
    }
}
