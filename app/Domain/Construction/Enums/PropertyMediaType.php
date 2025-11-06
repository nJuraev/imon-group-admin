<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PropertyMediaType: string
{
    use EnumMapsTrait;

    case LAYOUT = 'layout';
    case INTERIOR_PHOTO = 'interior_photo';
    case INTERIOR_VIDEO = 'interior_video';
    case EXTERIOR_PHOTO = 'exterior_photo';
    case PLAN_3D = 'plan_3d';
    case VIRTUAL_TOUR = 'virtual_tour';

    public function label(): string
    {
        return match ($this) {
            self::LAYOUT => 'Планировка',
            self::INTERIOR_PHOTO => 'Фотография интерьера',
            self::INTERIOR_VIDEO => 'Видео интерьера',
            self::EXTERIOR_PHOTO => 'Фотография экстерьера',
            self::PLAN_3D => '3D планировка',
            self::VIRTUAL_TOUR => 'Виртуальный тур',
        };
    }

    public function acceptedMimeTypes(): array
    {
        return match ($this) {
            self::LAYOUT, self::INTERIOR_PHOTO, self::EXTERIOR_PHOTO, self::PLAN_3D => [
                'image/jpeg',
                'image/png',
                'image/webp',
            ],
            self::INTERIOR_VIDEO => [
                'video/mp4',
                'video/webm',
                'video/avi',
            ],
            self::VIRTUAL_TOUR => [
                'text/html',
                'application/json',
            ],
        };
    }

    public function maxFileSize(): int
    {
        return match ($this) {
            self::LAYOUT, self::INTERIOR_PHOTO, self::EXTERIOR_PHOTO, self::PLAN_3D => 5 * 1024 * 1024, // 5MB
            self::INTERIOR_VIDEO => 100 * 1024 * 1024, // 100MB
            self::VIRTUAL_TOUR => 1 * 1024 * 1024, // 1MB
        };
    }

    public function isImage(): bool
    {
        return in_array($this, [
            self::LAYOUT,
            self::INTERIOR_PHOTO,
            self::EXTERIOR_PHOTO,
            self::PLAN_3D,
        ], true);
    }

    public function isVideo(): bool
    {
        return $this === self::INTERIOR_VIDEO;
    }

    public function isInteractive(): bool
    {
        return $this === self::VIRTUAL_TOUR;
    }
}
