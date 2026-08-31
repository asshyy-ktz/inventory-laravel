<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Return = 'return';

    /**
     * Whether this movement type increases stock (positive) or decreases it.
     */
    public function isInbound(): bool
    {
        return in_array($this, [self::Purchase, self::TransferIn, self::Return], true);
    }

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
