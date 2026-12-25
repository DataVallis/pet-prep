<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/real-pets/{realPet}/assistant/messages (M6-A01): the question (2–1000
 * characters); `not_emergency` = the parent saw the emergency warning and still wants an answer.
 */
class AskRealPetAssistantRequest extends FormRequest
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
            'text' => ['required', 'string', 'min:2', 'max:1000'],
            'not_emergency' => ['sometimes', 'boolean'],
        ];
    }
}
