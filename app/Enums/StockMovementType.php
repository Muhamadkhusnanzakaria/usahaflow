<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stok masuk',
            self::Out => 'Stok keluar',
            self::Adjustment => 'Koreksi stok',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::In => 'success',
            self::Out => 'warning',
            self::Adjustment => 'neutral',
        };
    }

    /**
     * In and out movements always take a positive quantity from the form; the
     * direction comes from the type. An adjustment carries its own sign.
     */
    public function direction(): int
    {
        return match ($this) {
            self::In => 1,
            self::Out => -1,
            self::Adjustment => 0,
        };
    }
}
