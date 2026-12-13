<?php

namespace App\Http\Requests;

use App\Services\RealPet\RealPetService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/real-pets/{realPet}/tasks (`kind` + optional `title`; `custom` needs a title)
 * and PATCH …/tasks/{task} (only `title`) — M6-P02.
 */
class RealPetTaskRequest extends FormRequest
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
        if ($this->isMethod('patch')) {
            return ['title' => ['present', 'nullable', 'string', 'max:60']];
        }

        return [
            'kind' => ['required', 'string', 'in:'.implode(',', RealPetService::TASK_KINDS)],
            'title' => ['nullable', 'string', 'max:60'],
        ];
    }
}
