<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case Damage = 'damage';
    case Theft = 'theft';
    case Audit = 'audit';
    case Return = 'return';
    case Expired = 'expired';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
