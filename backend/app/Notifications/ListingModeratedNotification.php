<?php

namespace App\Notifications;

use App\Enums\PartStatus;
use App\Models\Part;

/**
 * Fired when an administrator approves or rejects a merchant's listing
 * (FR-16.3/16.4). Delivered to the owning merchant.
 */
class ListingModeratedNotification extends RabeshNotification
{
    public function __construct(
        public readonly Part $part,
    ) {
    }

    public function type(): string
    {
        return 'listing_moderated';
    }

    public function title(object $notifiable): string
    {
        return $this->part->status === PartStatus::Active
            ? __('messages.notifications.listing_moderated.approved_title')
            : __('messages.notifications.listing_moderated.rejected_title');
    }

    public function body(object $notifiable): string
    {
        if ($this->part->status === PartStatus::Active) {
            return __('messages.notifications.listing_moderated.approved_body', [
                'title' => $this->part->title,
            ]);
        }

        return __('messages.notifications.listing_moderated.rejected_body', [
            'title' => $this->part->title,
            'reason' => $this->part->rejected_reason ?: __('messages.notifications.listing_moderated.no_reason'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(object $notifiable): array
    {
        return [
            'part_id' => $this->part->id,
            'status' => $this->part->status->value,
            'rejected_reason' => $this->part->rejected_reason,
        ];
    }
}
