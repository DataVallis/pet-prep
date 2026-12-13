<?php

namespace App\Http\Requests;

use App\Services\RealPet\RealPetService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/real-pets/{realPet}/reminders and PATCH …/reminders/{reminder} (M6-P02):
 * a health reminder — `kind`, optional `title` (required for `other`), `next_due_on` (Y-m-d,
 * 2000-01-01 … 2100-12-31), `repeat_days` (1–730, null = once), `note` (≤ 500).
 */
class RealPetReminderRequest extends FormRequest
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
        $patch = $this->isMethod('patch') ? ['sometimes'] : [];

        return [
            'kind' => [...$patch, 'required', 'string', 'in:'.implode(',', RealPetService::REMINDER_KINDS)],
            'title' => [...$patch, 'nullable', 'string', 'max:60'],
            'next_due_on' => [...$patch, 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'repeat_days' => [...$patch, 'nullable', 'integer', 'min:1', 'max:730'],
            'note' => [...$patch, 'nullable', 'string', 'max:500'],
        ];
    }
}
