<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /api/parent/real-pet-assistant/consent (M6-A01): the version of the text the parent saw. */
class RealPetAssistantConsentRequest extends FormRequest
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
        return ['version' => ['required', 'string', 'max:16']];
    }
}
