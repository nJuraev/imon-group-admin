<?php

declare(strict_types=1);

namespace App\Domain\Client\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum InterestType: string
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

    public function color(): string
    {
        return match ($this) {
            self::APARTMENT => 'blue',
            self::COMMERCIAL => 'purple',
            self::PARKING => 'orange',
            self::STORAGE => 'gray',
            self::PENTHOUSE => 'gold',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::APARTMENT => 'mdi-home',
            self::COMMERCIAL => 'mdi-office-building',
            self::PARKING => 'mdi-car',
            self::STORAGE => 'mdi-package-variant',
            self::PENTHOUSE => 'mdi-home-city',
        };
    }
}

