<?php

namespace App\Enums;

enum Role: string
{
    case Customer = 'customer';
    case Merchant = 'merchant';
    case Driver = 'driver';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Merchant => 'Merchant',
            self::Driver => 'Delivery Driver',
            self::Admin => 'Administrator',
        };
    }

    /** Roles that require administrator approval before they can log in (FR-1.4). */
    public function requiresApproval(): bool
    {
        return in_array($this, [self::Merchant, self::Driver], true);
    }

    /** Roles served by the mobile app vs. the web portal. */
    public function isMobile(): bool
    {
        return in_array($this, [self::Customer, self::Driver], true);
    }
}
