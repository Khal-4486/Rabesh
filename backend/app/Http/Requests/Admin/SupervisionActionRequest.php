<?php

namespace App\Http\Requests\Admin;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Moderation action on a flagged consultation conversation (UC-18 / FR-18.2).
 *
 * action:
 *   - warn    → record a warning against a participant (flag cleared)
 *   - suspend → ban a participant (user status → banned; flag cleared)
 *
 * `target_user_id` must reference an actual participant of the bound
 * conversation (customer / merchant / specialist).
 */
class SupervisionActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['warn', 'suspend'])],
            'target_user_id' => [
                'required',
                'integer',
                Rule::in($this->participantIds()),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'An action is required.',
            'action.in' => 'The action must be either warn or suspend.',
            'target_user_id.required' => 'A target participant is required.',
            'target_user_id.in' => 'The target user is not a participant in this conversation.',
            'note.max' => 'The note may not be longer than 500 characters.',
        ];
    }

    /**
     * Participant user IDs of the bound conversation (customer/merchant/specialist).
     *
     * @return array<int, int>
     */
    private function participantIds(): array
    {
        $conversation = $this->route('conversation');

        if (! $conversation instanceof Conversation) {
            return [];
        }

        return array_values(array_filter([
            $conversation->customer_id,
            $conversation->merchant_id,
            $conversation->specialist_id,
        ]));
    }
}
