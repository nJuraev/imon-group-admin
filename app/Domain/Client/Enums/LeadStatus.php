<?php

declare(strict_types=1);

namespace App\Domain\Client\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum LeadStatus: string
{
    use EnumMapsTrait;

    case NEW = 'new';
    case IN_PROGRESS = 'in_progress';
    case ON_HOLD = 'on_hold';
    case QUALIFIED = 'qualified';
    case SOLD = 'sold';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'Новая',
            self::IN_PROGRESS => 'В обработке',
            self::ON_HOLD => 'На паузе',
            self::QUALIFIED => 'Готов к продаже',
            self::SOLD => 'Продана',
            self::REJECTED => 'Отклонена',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NEW => 'blue',
            self::IN_PROGRESS => 'yellow',
            self::ON_HOLD => 'orange',
            self::QUALIFIED => 'purple',
            self::SOLD => 'green',
            self::REJECTED => 'red',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::NEW,
            self::IN_PROGRESS,
            self::ON_HOLD,
            self::QUALIFIED,
        ], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::SOLD,
            self::REJECTED,
        ], true);
    }

    public function canBeContacted(): bool
    {
        return in_array($this, [
            self::NEW,
            self::IN_PROGRESS,
            self::ON_HOLD,
            self::QUALIFIED,
        ], true);
    }

    public function canBeSold(): bool
    {
        return in_array($this, [
            self::IN_PROGRESS,
            self::ON_HOLD,
            self::QUALIFIED,
        ], true);
    }

    public function isSold(): bool
    {
        return $this === self::SOLD;
    }

    public function isQualified(): bool
    {
        return $this === self::QUALIFIED;
    }
}

