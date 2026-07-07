<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Banned = 'banned';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
