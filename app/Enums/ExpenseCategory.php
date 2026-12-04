<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Operational = 'operational';
    case Marketing = 'marketing';
    case Payroll = 'payroll';
    case Rent = 'rent';
    case Utilities = 'utilities';
    case Tax = 'tax';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operasional',
            self::Marketing => 'Pemasaran',
            self::Payroll => 'Gaji',
            self::Rent => 'Sewa',
            self::Utilities => 'Utilitas',
            self::Tax => 'Pajak',
            self::Other => 'Lain-lain',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Operational => 'brand',
            self::Marketing => 'success',
            self::Payroll => 'warning',
            self::Rent, self::Utilities => 'neutral',
            self::Tax => 'danger',
            self::Other => 'neutral',
        };
    }
}
