<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Issued => 'Diterbitkan',
            self::PartiallyPaid => 'Sebagian Dibayar',
            self::Paid => 'Lunas',
        };
    }

    /**
     * Badge tone used by the Blade status badge component.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Issued => 'brand',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
        };
    }

    /**
     * Statuses that accept payment recording. A draft has not been issued,
     * and a paid invoice has no remaining balance.
     *
     * @return list<self>
     */
    public static function payableStates(): array
    {
        return [self::Issued, self::PartiallyPaid];
    }

    public function isPayable(): bool
    {
        return in_array($this, self::payableStates(), true);
    }
}
