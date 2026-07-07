<?php

namespace App\Notifications;

use App\Models\Bid;

/**
 * Fired when a merchant submits a bid on a customer's part request (FR-7.2/13.2).
 * Delivered to the requesting customer.
 */
class NewBidNotification extends RabeshNotification
{
    public function __construct(
        public readonly Bid $bid,
    ) {
    }

    public function type(): string
    {
        return 'new_bid';
    }

    public function title(object $notifiable): string
    {
        return __('messages.notifications.new_bid.title');
    }

    public function body(object $notifiable): string
    {
        $partName = $this->bid->partRequest?->part_name ?? '';

        return __('messages.notifications.new_bid.body', [
            'part' => $partName,
            'price' => $this->bid->price,
            'currency' => 'LYD',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'bid_id' => $this->bid->id,
            'part_request_id' => $this->bid->part_request_id,
            'price' => (string) $this->bid->price,
        ];
    }
}
