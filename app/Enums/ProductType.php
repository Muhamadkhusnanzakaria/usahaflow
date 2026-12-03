<?php

namespace App\Enums;

enum ProductType: string
{
    case Product = 'product';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Service => 'Jasa',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Product => 'brand',
            self::Service => 'neutral',
        };
    }

    /**
     * Only physical products may carry stock movements.
     */
    public function tracksStockByDefault(): bool
    {
        return $this === self::Product;
    }
}
