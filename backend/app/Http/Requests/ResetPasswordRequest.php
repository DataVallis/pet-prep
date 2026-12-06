<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

/**
 * POST /api/password/reset (M2-10b) — public; per-IP throttle `password-reset`.
 * 422 `codes` {field: code}: `email_invalid`, `code_invalid`, `password_weak`, `password_mismatch`.
 * Same password policy as sign-up (`Password::defaults()`).
 */
class ResetPasswordRequest extends FormRequest
{
    public const CODE_CODE_INVALID = 'code_invalid';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $email = $this->input('email');
        if (is_string($email)) {
            $merge['email'] = mb_strtolower(trim($email));
        }
        $code = $this->input('code');
        if (is_string($code)) {
            // »123 456«, »123-456« → 123456
            $merge['code'] = preg_replace('/[\s-]/', '', $code);
        }
        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            // 6 digits.
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        $failed = $validator->failed();
        $codes = [];
        foreach ($validator->errors()->keys() as $field) {
            $codes[$field] = match ($field) {
                'email' => RegisterParentRequest::CODE_EMAIL_INVALID,
                'code' => self::CODE_CODE_INVALID,
                'password' => array_keys($failed[$field] ?? []) === ['Confirmed']
                    ? RegisterParentRequest::CODE_PASSWORD_MISMATCH
                    : RegisterParentRequest::CODE_PASSWORD_WEAK,
                default => 'invalid',
            };
        }

        throw new HttpResponseException(RegisterParentRequest::errorResponse($validator->errors()->toArray(), $codes));
    }

    public function emailAddress(): string
    {
        return (string) $this->validated('email');
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }

    public function plainPassword(): string
    {
        return (string) $this->validated('password');
    }
}
