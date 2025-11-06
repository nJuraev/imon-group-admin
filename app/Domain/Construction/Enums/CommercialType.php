<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum CommercialType: string
{
    use EnumMapsTrait;

    case SHOP = 'shop';
    case OFFICE = 'office';
    case RESTAURANT = 'restaurant';
    case WAREHOUSE = 'warehouse';

    public function label(): string
    {
        return match ($this) {
            self::SHOP => 'Магазин',
            self::OFFICE => 'Офис',
            self::RESTAURANT => 'Ресторан',
            self::WAREHOUSE => 'Склад',
        };
    }

    public function minCeilingHeight(): float
    {
        return match ($this) {
            self::SHOP => 2.8,
            self::OFFICE => 2.7,
            self::RESTAURANT => 3.0,
            self::WAREHOUSE => 3.5,
        };
    }

    public function expectedYield(): float
    {
        return match ($this) {
            self::SHOP => 12.0,
            self::OFFICE => 8.0,
            self::RESTAURANT => 15.0,
            self::WAREHOUSE => 10.0,
        };
    }
}
