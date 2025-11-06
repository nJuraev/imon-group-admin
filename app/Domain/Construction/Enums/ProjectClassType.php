<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ProjectClassType: string
{
    use EnumMapsTrait;

    case COMFORT = 'comfort';
    case COMFORT_PLUS = 'comfort_plus';
    case BUSINESS = 'business';

    public function label(): string
    {
        return match ($this) {
            self::COMFORT => 'Комфорт',
            self::COMFORT_PLUS => 'Комфорт+',
            self::BUSINESS => 'Бизнес класс',
        };
    }

    public function priceMultiplier(): float
    {
        return match ($this) {
            self::COMFORT => 1.0,
            self::COMFORT_PLUS => 1.2,
            self::BUSINESS => 1.5,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::COMFORT => 'Доступное жилье с базовой инфраструктурой',
            self::COMFORT_PLUS => 'Улучшенная планировка и дополнительные удобства',
            self::BUSINESS => 'Премиум жилье с высоким уровнем комфорта',
        };
    }
}

