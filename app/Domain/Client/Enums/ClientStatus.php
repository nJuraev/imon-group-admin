<?php

declare(strict_types=1);

namespace App\Domain\Client\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum ClientStatus: string
{
    use EnumMapsTrait;

    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Активный',
            self::INACTIVE => 'Неактивный',
            self::BLOCKED => 'Заблокирован',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ACTIVE => 'green',
            self::INACTIVE => 'gray',
            self::BLOCKED => 'red',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }

    public function canMakePurchases(): bool
    {
        return $this === self::ACTIVE;
    }
}
