<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PropertyStatus: string
{
    use EnumMapsTrait;

    case AVAILABLE = 'available';
    case RESERVED = 'reserved';
    case SOLD = 'sold';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Доступна',
            self::RESERVED => 'Забронирована',
            self::SOLD => 'Продана',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AVAILABLE => 'green',
            self::RESERVED => 'yellow',
            self::SOLD => 'red',
        };
    }

    public function isAvailable(): bool
    {
        return $this === self::AVAILABLE;
    }

    public function isSold(): bool
    {
        return $this === self::SOLD;
    }
}
