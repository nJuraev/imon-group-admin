<?php

declare(strict_types=1);

namespace App\Domain\Construction\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum FinishingType: string
{
    use EnumMapsTrait;

    case WHITE_BOX = 'white_box';
    case WITHOUT_FINISHING = 'without_finishing';
    case HOUSE_DELIVERED = 'house_delivered';

    public function label(): string
    {
        return match ($this) {
            self::WHITE_BOX => 'White box',
            self::WITHOUT_FINISHING => 'Без отделки',
            self::HOUSE_DELIVERED => 'Дом сдан',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::WHITE_BOX => 'Базовая отделка с белыми стенами',
            self::WITHOUT_FINISHING => 'Черновая отделка без чистовых работ',
            self::HOUSE_DELIVERED => 'Готовое к заселению жилье',
        };
    }

    public function isReadyToLive(): bool
    {
        return $this === self::HOUSE_DELIVERED;
    }
}

