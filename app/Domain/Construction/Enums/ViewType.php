<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ViewType: string
{
    use EnumMapsTrait;

    case COURTYARD = 'courtyard';
    case STREET = 'street';
    case PARK = 'park';

    public function label(): string
    {
        return match ($this) {
            self::COURTYARD => 'Двор',
            self::STREET => 'Улица',
            self::PARK => 'Парк',
        };
    }

    public function value(): string
    {
        return match ($this) {
            self::COURTYARD => '5',
            self::STREET => '8',
            self::PARK => '10',
        };
    }
}
