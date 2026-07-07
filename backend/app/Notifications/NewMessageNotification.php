<?php

namespace App\Notifications;

use App\Models\Message;

/**
 * Fired when a chat message arrives while the recipient is offline (FR-8.4).
 */
class NewMessageNotification extends RabeshNotification
{
    public function __construct(
        public readonly Message $message,
    ) {
    }

    public function type(): string
    {
        return 'new_message';
    }

    public function title(object $notifiable): string
    {
        $sender = $this->message->sender?->name ?? __('messages.notifications.new_message.default_sender');

        return __('messages.notifications.new_message.title', ['sender' => $sender]);
    }

    public function body(object $notifiable): string
    {
        if (! empty($this->message->body)) {
            return \Illuminate\Support\Str::limit($this->message->body, 120);
        }

        return __('messages.notifications.new_message.image');
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'message_id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id' => $this->message->sender_id,
        ];
    }
}
