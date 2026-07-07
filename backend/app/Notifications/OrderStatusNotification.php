<?php

namespace App\Notifications;

use App\Models\Order;

/**
 * Fired on every order status change (FR-9.1/9.2). Delivered to the affected
 * party (customer, merchant, or driver) via in-app + FCM.
 */
class OrderStatusNotification extends RabeshNotification
{
    public function __construct(
        public readonly Order $order,
        public readonly ?string $note = null,
    ) {
    }

    public function type(): string
    {
        return 'order_status';
    }

    public function title(object $notifiable): string
    {
        return __('messages.notifications.order_status.title', ['code' => $this->order->code]);
    }

    public function body(object $notifiable): string
    {
        return __('messages.notifications.order_status.body', [
            'code' => $this->order->code,
            'status' => $this->order->status->label(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_code' => $this->order->code,
            'status' => $this->order->status->value,
            'note' => $this->note,
        ];
    }
}
