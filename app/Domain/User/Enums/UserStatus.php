<?php

declare(strict_types=1);

namespace App\Domain\User\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum UserStatus: string
{
    use EnumMapsTrait;

    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SUSPENDED = 'suspended';
    case PENDING = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Активный',
            self::INACTIVE => 'Неактивный',
            self::SUSPENDED => 'Заблокирован',
            self::PENDING => 'В ожидании',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function canLogin(): bool
    {
        return in_array($this, [self::ACTIVE], true);
    }
}
