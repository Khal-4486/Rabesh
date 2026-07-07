<?php

namespace App\Enums;

enum PartStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** Statuses visible to customers in the catalog. */
    public function isPurchasable(): bool
    {
        return $this === self::Active;
    }
}
