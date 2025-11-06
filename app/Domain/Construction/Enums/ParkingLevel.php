<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ParkingLevel: string
{
    use EnumMapsTrait;

    case UNDERGROUND = 'underground';
    case GROUND = 'ground';
    case ROOF = 'roof';

    public function label(): string
    {
        return match ($this) {
            self::UNDERGROUND => 'Подземная',
            self::GROUND => 'Наземная',
            self::ROOF => 'Крыша',
        };
    }

    public function priceModifier(): float
    {
        return match ($this) {
            self::UNDERGROUND => 1.2,
            self::GROUND => 1.0,
            self::ROOF => 0.8,
        };
    }

    public function isCovered(): bool
    {
        return in_array($this, [self::UNDERGROUND, self::ROOF], true);
    }
}
