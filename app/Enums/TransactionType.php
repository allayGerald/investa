<?php

namespace App\Enums;

enum TransactionType: string
{
    case BUY = 'buy';
    case SELL = 'sell';

    public function label(): string
    {
        return match ($this) {
            self::BUY => 'Buy',
            self::SELL => 'Sell',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::BUY => 'green',
            self::SELL => 'red',
        };
    }

    public function isBuy(): bool
    {
        return $this === self::BUY;
    }

    public function isSell(): bool
    {
        return $this === self::SELL;
    }
}
