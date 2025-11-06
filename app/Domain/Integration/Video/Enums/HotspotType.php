<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum HotspotType: string
{
    use EnumMapsTrait;

    case NAVIGATION = 'navigation';
    case INFO = 'info';
    case MEDIA = 'media';
    case LINK = 'link';

    public function label(): string
    {
        return match ($this) {
            self::NAVIGATION => 'Навигация',
            self::INFO => 'Информация',
            self::MEDIA => 'Медиа',
            self::LINK => 'Ссылка',
        };
    }

    public function defaultIcon(): string
    {
        return match ($this) {
            self::NAVIGATION => 'arrow',
            self::INFO => 'info',
            self::MEDIA => 'play',
            self::LINK => 'link',
        };
    }

    public function requiresTarget(): bool
    {
        return in_array($this, [self::NAVIGATION, self::LINK], true);
    }
}
