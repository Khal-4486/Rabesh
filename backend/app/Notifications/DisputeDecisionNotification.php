<?php

namespace App\Notifications;

use App\Models\ReturnRequest;

/**
 * Fired when an administrator resolves a return/dispute (FR-17.1/17.2).
 * Delivered to the customer who opened the dispute.
 */
class DisputeDecisionNotification extends RabeshNotification
{
    public function __construct(
        public readonly ReturnRequest $returnRequest,
    ) {
    }

    public function type(): string
    {
        return 'dispute_decision';
    }

    public function title(object $notifiable): string
    {
        return __('messages.notifications.dispute_decision.title');
    }

    public function body(object $notifiable): string
    {
        return __('messages.notifications.dispute_decision.body', [
            'status' => $this->returnRequest->status->label(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'return_request_id' => $this->returnRequest->id,
            'order_id' => $this->returnRequest->order_id,
            'status' => $this->returnRequest->status->value,
            'resolution_note' => $this->returnRequest->resolution_note,
        ];
    }
}
