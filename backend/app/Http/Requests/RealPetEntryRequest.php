<?php

namespace App\Http\Requests;

use App\Services\RealPet\RealPetService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/real-pets/{realPet}/entries (M6-P02): a log entry — `weight` (weight_grams
 * 1–150 000), `walk` (minutes 1–600) or `health` (kind, optional title, e.g. a vet visit);
 * optional `on_date` (Y-m-d, default today) and `note`.
 */
class RealPetEntryRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:weight,walk,health'],
            'on_date' => ['nullable', 'date_format:Y-m-d'],
            'weight_grams' => ['required_if:type,weight', 'nullable', 'integer', 'min:1', 'max:150000'],
            'minutes' => ['required_if:type,walk', 'nullable', 'integer', 'min:1', 'max:600'],
            'kind' => ['nullable', 'string', 'in:'.implode(',', RealPetService::REMINDER_KINDS)],
            'title' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
