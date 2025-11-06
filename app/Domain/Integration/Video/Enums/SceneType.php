<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum SceneType: string
{
    use EnumMapsTrait;

    case ROOM = 'room';
    case EXTERIOR = 'exterior';
    case COMMON_AREA = 'common_area';

    public function label(): string
    {
        return match ($this) {
            self::ROOM => 'Комната',
            self::EXTERIOR => 'Экстерьер',
            self::COMMON_AREA => 'Общая зона',
        };
    }

    public function isIndoor(): bool
    {
        return in_array($this, [self::ROOM, self::COMMON_AREA], true);
    }

    public function isOutdoor(): bool
    {
        return $this === self::EXTERIOR;
    }
}
