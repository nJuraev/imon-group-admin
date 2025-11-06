<?php

declare(strict_types=1);

namespace App\Domain\User\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum UserRole: string
{
    use EnumMapsTrait;

    case ADMIN = 'admin';
    case DIRECTOR = 'director';
    case SALES_MANAGER = 'sales_manager';
    //case MANAGER = 'manager';
    //case FOREMAN = 'foreman';
    //case ACCOUNTANT = 'accountant';
    //case CLIENT = 'client';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Администратор',
            self::DIRECTOR => 'Директор',
            self::SALES_MANAGER => 'Менеджер по продажам',
            //self::MANAGER => 'Менеджер',
            //self::FOREMAN => 'Прораб',
            //self::ACCOUNTANT => 'Бухгалтер',
            //self::CLIENT => 'Клиент',
        };
    }

    public function canAccessAdmin(): bool
    {
        return match ($this) {
            self::ADMIN, self::DIRECTOR, self::SALES_MANAGER => true, /*self::MANAGER, self::FOREMAN, self::ACCOUNTANT => true*/
            //self::CLIENT => false,
        };
    }
}
