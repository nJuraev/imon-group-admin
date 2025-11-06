<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ParkingType: string
{
    use EnumMapsTrait;

    case STANDARD = 'standard';
    case DISABLED = 'disabled';
    case ELECTRIC = 'electric';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Стандартное',
            self::DISABLED => 'Для инвалидов',
            self::ELECTRIC => 'Электромобили',
        };
    }

    public function hasSpecialRequirements(): bool
    {
        return in_array($this, [self::DISABLED, self::ELECTRIC], true);
    }
}
