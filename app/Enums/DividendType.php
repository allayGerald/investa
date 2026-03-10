<?php

namespace App\Enums;

enum DividendType: string
{
    case REGULAR = 'regular';
    case SPECIAL = 'special';
    case STOCK = 'stock';
    case RETURN_OF_CAPITAL = 'return_of_capital';

    public function label(): string
    {
        return match ($this) {
            self::REGULAR => 'Regular Dividend',
            self::SPECIAL => 'Special Dividend',
            self::STOCK => 'Stock Dividend',
            self::RETURN_OF_CAPITAL => 'Return of Capital',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::REGULAR => 'green',
            self::SPECIAL => 'blue',
            self::STOCK => 'purple',
            self::RETURN_OF_CAPITAL => 'orange',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::REGULAR => 'Quarterly or annual cash dividend',
            self::SPECIAL => 'One-time special cash dividend',
            self::STOCK => 'Additional shares instead of cash',
            self::RETURN_OF_CAPITAL => 'Return of invested capital',
        };
    }

    public function isTaxable(): bool
    {
        return match ($this) {
            self::REGULAR => true,
            self::SPECIAL => true,
            self::STOCK => false, // Usually not taxable until sold
            self::RETURN_OF_CAPITAL => false, // Reduces cost basis
        };
    }
}
