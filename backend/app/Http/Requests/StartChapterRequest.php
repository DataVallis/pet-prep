<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/parent/pets/{pet}/chapters/start (CHAPTERS_SPEC §2.2): `product_id` (a chapter
 * store product; unknown → 422 `unknown_product`). Optional header `Idempotency-Key` (the store
 * transaction id). Parents only; the pet's family is checked in the controller (404).
 */
class StartChapterRequest extends FormRequest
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
            'product_id' => ['required', 'string', 'max:255'],
        ];
    }

    public function productId(): string
    {
        return (string) $this->validated('product_id');
    }

    /** The Idempotency-Key header (trimmed, ≤ 255 characters), or null. */
    public function idempotencyKey(): ?string
    {
        $key = trim((string) $this->header('Idempotency-Key', ''));

        return $key === '' ? null : mb_substr($key, 0, 255);
    }
}
