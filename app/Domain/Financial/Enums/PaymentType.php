<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PaymentType: string
{
    use EnumMapsTrait;

    case DOWN_PAYMENT = 'down_payment';
    case MONTHLY = 'monthly';
    case FINAL = 'final';
    case PENALTY = 'penalty';

    public function label(): string
    {
        return match ($this) {
            self::DOWN_PAYMENT => 'Первоначальный взнос',
            self::MONTHLY => 'Ежемесячный платеж',
            self::FINAL => 'Окончательный платеж',
            self::PENALTY => 'Пеня',
        };
    }

    public function isRegular(): bool
    {
        return in_array($this, [self::DOWN_PAYMENT, self::MONTHLY, self::FINAL], true);
    }

    public function isPenalty(): bool
    {
        return $this === self::PENALTY;
    }

    public function order(): int
    {
        return match ($this) {
            self::DOWN_PAYMENT => 1,
            self::MONTHLY => 2,
            self::FINAL => 3,
            self::PENALTY => 4,
        };
    }
}
