<?php

declare(strict_types=1);

namespace App\Domain\Financial\Enums;

use App\Utils\Traits\EnumMapsTrait;

enum DocumentType: string
{
    use EnumMapsTrait;

    case CONTRACT = 'contract';
    case CERTIFICATE = 'certificate';
    case INVOICE = 'invoice';
    case AGREEMENT = 'agreement';
    case RECEIPT = 'receipt';

    public function label(): string
    {
        return match ($this) {
            self::CONTRACT => 'Договор',
            self::CERTIFICATE => 'Справка',
            self::INVOICE => 'Счет',
            self::AGREEMENT => 'Соглашение',
            self::RECEIPT => 'Квитанция',
        };
    }

    public function templatePath(): string
    {
        return match ($this) {
            self::CONTRACT => 'templates/contracts/',
            self::CERTIFICATE => 'templates/certificates/',
            self::INVOICE => 'templates/invoices/',
            self::AGREEMENT => 'templates/agreements/',
            self::RECEIPT => 'templates/receipts/',
        };
    }

    public function requiresSignature(): bool
    {
        return in_array($this, [self::CONTRACT, self::AGREEMENT], true);
    }
}
