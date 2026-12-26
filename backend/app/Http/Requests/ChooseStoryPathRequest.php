<?php

namespace App\Http\Requests;

use App\Enums\StoryPath;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /api/parent/pets/{pet}/story (M6-C08, CHAPTERS_SPEC §4a.3): the path the parent chose.
 * `confirmed` = the parent confirmed the final path (needed for `finished` only). Parents only;
 * the pet's family is checked in the controller (404).
 */
class ChooseStoryPathRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageFamily', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', Rule::enum(StoryPath::class)],
            'confirmed' => ['sometimes', 'boolean'],
        ];
    }

    public function path(): StoryPath
    {
        return StoryPath::from($this->string('path')->value());
    }

    public function confirmed(): bool
    {
        return $this->boolean('confirmed');
    }
}
