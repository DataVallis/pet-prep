<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * POST /api/password/forgot (M2-10b) — public; per-IP throttle `password-forgot`.
 * A malformed address → 422 `codes.email = email_invalid` (says nothing about accounts).
 */
class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(RegisterParentRequest::errorResponse(
            $validator->errors()->toArray(),
            ['email' => RegisterParentRequest::CODE_EMAIL_INVALID],
        ));
    }

    public function emailAddress(): string
    {
        return (string) $this->validated('email');
    }
}
