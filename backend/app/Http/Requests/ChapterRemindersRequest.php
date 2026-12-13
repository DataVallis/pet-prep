<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /api/parent/pets/{pet}/chapters/reminders (M6-C03, CHAPTERS_SPEC §2a): the parent's switch
 * »Opomniki za nova poglavja«. Parents only; the pet's family is checked in the controller (404).
 */
class ChapterRemindersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewBilling', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }

    public function enabled(): bool
    {
        return $this->boolean('enabled');
    }
}
