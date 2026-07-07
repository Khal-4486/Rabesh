<?php

namespace App\Enums;

enum PartRequestStatus: string
{
    case Open = 'open';
    case Fulfilled = 'fulfilled';
    case Expired = 'expired';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function acceptsBids(): bool
    {
        return $this === self::Open;
    }
}
