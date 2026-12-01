<?php

namespace App\Enums;

enum PlatformInvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Paid = 'paid';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Issued => 'Diterbitkan',
            self::Paid => 'Lunas',
            self::Void => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Issued => 'warning',
            self::Paid => 'success',
            self::Void => 'danger',
        };
    }

    public function isPayable(): bool
    {
        return in_array($this, [self::Draft, self::Issued], true);
    }
}
