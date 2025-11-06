<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ProjectStatus: string
{
    use EnumMapsTrait;

    case PLANNING = 'planning';
    case IN_PROGRESS = 'in_progress';
    case ON_HOLD = 'on_hold';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PLANNING => 'Планирование',
            self::IN_PROGRESS => 'В работе',
            self::ON_HOLD => 'Приостановлен',
            self::COMPLETED => 'Завершен',
            self::CANCELLED => 'Отменен',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PLANNING, self::IN_PROGRESS], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED], true);
    }

    public function color(): string
    {
        return match ($this) {
            self::PLANNING => 'blue',
            self::IN_PROGRESS => 'yellow',
            self::ON_HOLD => 'orange',
            self::COMPLETED => 'green',
            self::CANCELLED => 'red',
        };
    }
}
