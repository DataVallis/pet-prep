<?php

namespace App\Http\Requests;

use App\Enums\HolidaySitter;
use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /api/child/pet/holiday/prepare (M6-N03): the sitter and the packed bag, both from fixed lists. */
class PrepareHolidayRequest extends FormRequest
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
            'sitter' => ['required', Rule::enum(HolidaySitter::class)],
            'packed' => ['required', 'array', 'max:10'],
            'packed.*' => ['string', 'max:20'],
        ];
    }
}
