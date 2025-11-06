<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PaymentScheduleStatus: string
{
    use EnumMapsTrait;

    case PENDING = 'pending';
    case PAID = 'paid';
    case OVERDUE = 'overdue';
    case CANCELLED = 'cancelled';
    case PARTIAL = 'partial';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Ожидает оплаты',
            self::PAID => 'Оплачено',
            self::OVERDUE => 'Просрочено',
            self::CANCELLED => 'Отменено',
            self::PARTIAL => 'Частично оплачено',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'blue',
            self::PAID => 'green',
            self::OVERDUE => 'red',
            self::CANCELLED => 'gray',
            self::PARTIAL => 'yellow',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::PARTIAL], true);
    }

    public function requiresAction(): bool
    {
        return in_array($this, [self::PENDING, self::OVERDUE, self::PARTIAL], true);
    }
}
