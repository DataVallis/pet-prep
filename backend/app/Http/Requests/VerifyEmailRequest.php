<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * POST /api/parent/email/verify (M2-10b) — `{code}` (6 digits; spaces / dashes ignored).
 * Malformed → 422 `codes.code = code_invalid`.
 */
class VerifyEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        if (is_string($code)) {
            $this->merge(['code' => preg_replace('/[\s-]/', '', $code)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(RegisterParentRequest::errorResponse(
            $validator->errors()->toArray(),
            ['code' => ResetPasswordRequest::CODE_CODE_INVALID],
        ));
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
