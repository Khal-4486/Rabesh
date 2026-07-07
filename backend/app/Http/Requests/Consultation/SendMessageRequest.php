<?php

namespace App\Http\Requests\Consultation;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Send a message into a conversation (FR-8.1/8.2). A message must carry text,
 * an image, or both. Participation (RBAC) is enforced here via
 * Conversation::hasParticipant so only members can post.
 */
class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        /** @var Conversation|null $conversation */
        $conversation = $this->route('conversation');

        return $conversation instanceof Conversation && $conversation->hasParticipant($user->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('body') && ! $this->hasFile('image')) {
                $validator->errors()->add('body', __('messages.consultations.message_empty'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.image' => __('messages.consultations.image_invalid'),
            'image.max' => __('messages.consultations.image_too_large'),
        ];
    }
}
