<?php

namespace App\Http\Requests;

use App\Models\Pet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/child/pet/recovery/lesson/answer (M6-V01): the chosen option
 * index (as shown) per question of the running attempt, in order.
 */
class RecoveryLessonAnswerRequest extends FormRequest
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
            'answers' => ['required', 'array', 'min:1', 'max:10'],
            'answers.*' => ['required', 'integer', 'min:0', 'max:9'],
        ];
    }

    /** @return list<int> */
    public function answers(): array
    {
        return array_map('intval', array_values($this->validated('answers')));
    }
}
