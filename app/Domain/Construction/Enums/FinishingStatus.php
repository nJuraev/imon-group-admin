<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum FinishingStatus: string
{
    use EnumMapsTrait;

    case ROUGH = 'rough';
    case FINE = 'fine';
    case DESIGNER = 'designer';

    public function label(): string
    {
        return match ($this) {
            self::ROUGH => 'Черновая',
            self::FINE => 'Чистовая', 
            self::DESIGNER => 'Дизайнерская',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ROUGH => 'Без отделки, черновая',
            self::FINE => 'Чистовая отделка',
            self::DESIGNER => 'Дизайнерская отделка',
        };
    }

    public function priceMultiplier(): float
    {
        return match ($this) {
            self::ROUGH => 1.0,
            self::FINE => 1.15,
            self::DESIGNER => 1.35,
        };
    }
}
