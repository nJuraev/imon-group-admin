<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum DocumentStatus: string
{
    use EnumMapsTrait;

    case DRAFT = 'draft';
    case GENERATED = 'generated';
    case SIGNED = 'signed';
    case ARCHIVED = 'archived';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Черновик',
            self::GENERATED => 'Сформирован',
            self::SIGNED => 'Подписан',
            self::ARCHIVED => 'Архивирован',
            self::CANCELLED => 'Отменен',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::GENERATED => 'blue',
            self::SIGNED => 'green',
            self::ARCHIVED => 'purple',
            self::CANCELLED => 'red',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::GENERATED], true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::DRAFT, self::GENERATED, self::SIGNED], true);
    }
}
