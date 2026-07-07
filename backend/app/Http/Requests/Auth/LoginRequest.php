<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Login validation (UC-02, FR-2.*). Accepts either an email or a phone number
 * in the `login` field; the controller resolves which and rejects
 * pending/banned/rejected accounts with a clear message.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public endpoint.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => __('messages.validation.login_required'),
            'password.required' => __('messages.validation.password_required'),
        ];
    }

    /**
     * Accept `email` or `phone` as aliases for the unified `login` field.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('login')) {
            $login = $this->input('email') ?? $this->input('phone');
            if ($login !== null) {
                $this->merge(['login' => $login]);
            }
        }

        if ($this->filled('login')) {
            $this->merge(['login' => trim((string) $this->input('login'))]);
        }
    }
}
