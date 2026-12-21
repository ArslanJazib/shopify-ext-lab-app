<?php

namespace App\Enums\Products;

use App\Enums\Concerns\HasOptions;

enum StockFilter: string
{
    use HasOptions;

    case InStock = 'in';
    case OutOfStock = 'out';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::OutOfStock => 'Out of stock',
        };
    }

    public function searchClause(): string
    {
        return match ($this) {
            self::InStock => 'inventory_total:>0',
            self::OutOfStock => 'inventory_total:<=0',
        };
    }
}
