<?php

declare(strict_types=1);

namespace App\Domain\Client\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum Gender: string
{
    use EnumMapsTrait;

    case MALE = 'male';
    case FEMALE = 'female';

    public function label(): string
    {
        return match ($this) {
            self::MALE => 'Мужской',
            self::FEMALE => 'Женский',
        };
    }

    public function prefix(): string
    {
        return match ($this) {
            self::MALE => 'г-н',
            self::FEMALE => 'г-жа',
        };
    }
}
