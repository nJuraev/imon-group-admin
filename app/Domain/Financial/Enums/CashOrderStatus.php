<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum CashOrderStatus: string
{
    use EnumMapsTrait;

    case DRAFT = 'draft';
    case ISSUED = 'issued';
    case CANCELLED = 'cancelled';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Черновик',
            self::ISSUED => 'Выписан',
            self::CANCELLED => 'Отменен',
            self::ARCHIVED => 'Архивирован',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::ISSUED => 'green',
            self::CANCELLED => 'red',
            self::ARCHIVED => 'purple',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::DRAFT;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::CANCELLED, self::ARCHIVED], true);
    }
}
