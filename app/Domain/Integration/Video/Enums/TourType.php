<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum TourType: string
{
    use EnumMapsTrait;

    case APARTMENT = 'apartment';
    case LOBBY = 'lobby';
    case COURTYARD = 'courtyard';
    case ROOF = 'roof';

    public function label(): string
    {
        return match ($this) {
            self::APARTMENT => 'Квартира',
            self::LOBBY => 'Лобби',
            self::COURTYARD => 'Двор',
            self::ROOF => 'Крыша',
        };
    }

    public function expectedDurationMinutes(): int
    {
        return match ($this) {
            self::APARTMENT => 8,
            self::LOBBY => 3,
            self::COURTYARD => 5,
            self::ROOF => 4,
        };
    }

    public function isInternal(): bool
    {
        return in_array($this, [self::APARTMENT, self::LOBBY], true);
    }
}
