<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum VideoQuality: string
{
    use EnumMapsTrait;

    case HD = 'HD';
    case FULL_HD = 'FullHD';
    case FOUR_K = '4K';

    public function label(): string
    {
        return match ($this) {
            self::HD => 'HD (720p)',
            self::FULL_HD => 'Full HD (1080p)',
            self::FOUR_K => '4K (2160p)',
        };
    }

    public function resolution(): array
    {
        return match ($this) {
            self::HD => ['width' => 1280, 'height' => 720],
            self::FULL_HD => ['width' => 1920, 'height' => 1080],
            self::FOUR_K => ['width' => 3840, 'height' => 2160],
        };
    }

    public function bitrate(): int
    {
        return match ($this) {
            self::HD => 2500,
            self::FULL_HD => 5000,
            self::FOUR_K => 15000,
        };
    }
}
