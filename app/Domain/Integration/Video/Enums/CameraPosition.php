<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum CameraPosition: string
{
    use EnumMapsTrait;

    case FACADE = 'facade';
    case COURTYARD = 'courtyard';
    case CONSTRUCTION_SITE = 'construction_site';
    case GENERAL_VIEW = 'general_view';

    public function label(): string
    {
        return match ($this) {
            self::FACADE => 'Фасад',
            self::COURTYARD => 'Двор',
            self::CONSTRUCTION_SITE => 'Стройплощадка',
            self::GENERAL_VIEW => 'Общий вид',
        };
    }

    public function priority(): int
    {
        return match ($this) {
            self::FACADE => 1,
            self::GENERAL_VIEW => 2,
            self::CONSTRUCTION_SITE => 3,
            self::COURTYARD => 4,
        };
    }

    public function isMainView(): bool
    {
        return in_array($this, [self::FACADE, self::GENERAL_VIEW], true);
    }
}
