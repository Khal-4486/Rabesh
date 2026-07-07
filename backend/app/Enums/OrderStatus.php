<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case ReadyForPickup = 'ready_for_pickup';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case UnderReview = 'under_review';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** Allowed forward transitions (drives the order state machine + guards). */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** @return self[] */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::ReadyForPickup, self::Cancelled],
            self::ReadyForPickup => [self::OutForDelivery],
            self::OutForDelivery => [self::Delivered],
            self::Delivered => [self::Completed, self::UnderReview],
            self::UnderReview => [self::Completed, self::Cancelled],
            default => [],
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Rejected, self::Cancelled], true);
    }
}
