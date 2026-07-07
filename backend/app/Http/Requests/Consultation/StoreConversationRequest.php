<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Open a consultation thread (UC-08). The authenticated user is always the
 * customer side of the conversation; they target a merchant, a specialist, or
 * both (at least one is required), optionally in the context of a part.
 */
class StoreConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'merchant_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'specialist_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'part_id' => ['sometimes', 'nullable', 'integer', 'exists:parts,id'],
            'subject' => ['required', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('merchant_id') && ! $this->filled('specialist_id')) {
                $validator->errors()->add('merchant_id', __('messages.consultations.recipient_required'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subject.required' => __('messages.consultations.subject_required'),
            'merchant_id.exists' => __('messages.consultations.merchant_missing'),
            'specialist_id.exists' => __('messages.consultations.specialist_missing'),
            'part_id.exists' => __('messages.consultations.part_missing'),
        ];
    }
}
