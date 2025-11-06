<?php

declare(strict_types=1);

namespace App\Domain\Client\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum LeadSource: string
{
    use EnumMapsTrait;

    case WEBSITE = 'website';
    case PHONE = 'phone';
    case EMAIL = 'email';
    case SOCIAL_MEDIA = 'social_media';
    case ADVERTISING = 'advertising';
    case REFERRAL = 'referral';
    case WALK_IN = 'walk_in';
    case EVENT = 'event';
    case PARTNER = 'partner';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::WEBSITE => 'Сайт',
            self::PHONE => 'Телефонный звонок',
            self::EMAIL => 'Email',
            self::SOCIAL_MEDIA => 'Социальные сети',
            self::ADVERTISING => 'Реклама',
            self::REFERRAL => 'Рекомендация',
            self::WALK_IN => 'Личное посещение',
            self::EVENT => 'Мероприятие',
            self::PARTNER => 'Партнер',
            self::OTHER => 'Другое',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::WEBSITE => 'blue',
            self::PHONE => 'green',
            self::EMAIL => 'purple',
            self::SOCIAL_MEDIA => 'pink',
            self::ADVERTISING => 'orange',
            self::REFERRAL => 'cyan',
            self::WALK_IN => 'teal',
            self::EVENT => 'indigo',
            self::PARTNER => 'amber',
            self::OTHER => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::WEBSITE => 'mdi-web',
            self::PHONE => 'mdi-phone',
            self::EMAIL => 'mdi-email',
            self::SOCIAL_MEDIA => 'mdi-share-variant',
            self::ADVERTISING => 'mdi-bullhorn',
            self::REFERRAL => 'mdi-account-group',
            self::WALK_IN => 'mdi-walk',
            self::EVENT => 'mdi-calendar-star',
            self::PARTNER => 'mdi-handshake',
            self::OTHER => 'mdi-dots-horizontal',
        };
    }

    public function isDigital(): bool
    {
        return in_array($this, [
            self::WEBSITE,
            self::EMAIL,
            self::SOCIAL_MEDIA,
        ], true);
    }

    public function requiresTracking(): bool
    {
        return in_array($this, [
            self::ADVERTISING,
            self::SOCIAL_MEDIA,
            self::PARTNER,
        ], true);
    }
}

