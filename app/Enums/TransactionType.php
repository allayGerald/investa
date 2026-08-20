<?php

namespace App\Enums;

enum TransactionType: string
{
    case BUY = 'buy';
    case SELL = 'sell';
    case SPLIT = 'split';

    public function label(): string
    {
        return match ($this) {
            self::BUY => 'Buy',
            self::SELL => 'Sell',
            self::SPLIT => 'Split',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::BUY => 'green',
            self::SELL => 'red',
            self::SPLIT => 'blue',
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

    public function isSplit(): bool
    {
        return $this === self::SPLIT;
    }
}
