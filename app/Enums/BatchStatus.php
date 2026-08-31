<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Depleted = 'depleted';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
