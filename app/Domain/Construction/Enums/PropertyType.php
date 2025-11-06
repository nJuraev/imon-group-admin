<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PropertyType: string
{
    use EnumMapsTrait;

    case APARTMENT = 'apartment';
    case COMMERCIAL = 'commercial';
    case PARKING = 'parking';
    case STORAGE = 'storage';
    case PENTHOUSE = 'penthouse';

    public function label(): string
    {
        return match ($this) {
            self::APARTMENT => 'Квартира',
            self::COMMERCIAL => 'Коммерческая недвижимость',
            self::PARKING => 'Парковочное место',
            self::STORAGE => 'Кладовая',
            self::PENTHOUSE => 'Пентхаус',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::APARTMENT => 'apartment.svg',
            self::COMMERCIAL => 'commercial.svg',
            self::PARKING => 'parking.svg',
            self::STORAGE => 'storage.svg',
            self::PENTHOUSE => 'penthouse.svg',
        };
    }

    public function isResidential(): bool
    {
        return in_array($this, [self::APARTMENT, self::PENTHOUSE], true);
    }

    public function isCommercial(): bool
    {
        return $this === self::COMMERCIAL;
    }
}
