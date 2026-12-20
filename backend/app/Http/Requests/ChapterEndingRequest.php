<?php

namespace App\Http\Requests;

use App\Enums\ChapterEnding;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /api/parent/pets/{pet}/chapters/ending (M6-C07, CHAPTERS_SPEC §4.4): how chapter 3 ends,
 * `calm` (»Mirna starost«) or `goodbye` (»Slovo«). Parents only; the pet's family is checked in the controller (404).
 */
class ChapterEndingRequest extends FormRequest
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
            'ending' => ['required', 'string', Rule::enum(ChapterEnding::class)],
        ];
    }

    public function ending(): ChapterEnding
    {
        return ChapterEnding::from((string) $this->string('ending'));
    }
}
