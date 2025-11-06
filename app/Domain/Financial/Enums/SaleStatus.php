<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum SaleStatus: string
{
    use EnumMapsTrait;

    case DRAFT = 'draft';
    case CONTRACT_SIGNED = 'contract_signed';
    case IN_PAYMENT = 'in_payment';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Черновик',
            self::CONTRACT_SIGNED => 'Договор подписан',
            self::IN_PAYMENT => 'В процессе оплаты',
            self::COMPLETED => 'Завершена',
            self::CANCELLED => 'Отменена',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::CONTRACT_SIGNED => 'blue',
            self::IN_PAYMENT => 'yellow',
            self::COMPLETED => 'green',
            self::CANCELLED => 'red',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::DRAFT, self::CONTRACT_SIGNED, self::IN_PAYMENT], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED], true);
    }

    public function canAcceptPayments(): bool
    {
        return in_array($this, [self::CONTRACT_SIGNED, self::IN_PAYMENT], true);
    }
}
