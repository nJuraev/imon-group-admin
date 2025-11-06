<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum PaymentMethod: string
{
    use EnumMapsTrait;

    case CASH = 'cash';
    case BANK_TRANSFER = 'bank_transfer';
    case CARD = 'card';
    case CRYPTO = 'crypto';

    public function label(): string
    {
        return match ($this) {
            self::CASH => 'Наличные',
            self::BANK_TRANSFER => 'Банковский перевод',
            self::CARD => 'Банковская карта',
            self::CRYPTO => 'Криптовалюта',
        };
    }

    public function requiresVerification(): bool
    {
        return in_array($this, [self::BANK_TRANSFER, self::CRYPTO], true);
    }

    public function isInstant(): bool
    {
        return in_array($this, [self::CASH, self::CARD], true);
    }

    public function icon(): string
    {
        return match ($this) {
            self::CASH => 'cash.svg',
            self::BANK_TRANSFER => 'bank.svg',
            self::CARD => 'card.svg',
            self::CRYPTO => 'crypto.svg',
        };
    }
}
