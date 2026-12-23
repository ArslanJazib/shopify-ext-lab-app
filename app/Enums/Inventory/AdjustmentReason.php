<?php

namespace App\Enums\Inventory;

use App\Enums\Concerns\HasOptions;

/**
 * reasons Shopify accepts for inventory changes (a subset of its list).
 */
enum AdjustmentReason: string
{
    use HasOptions;

    case Correction = 'correction';
    case CycleCount = 'cycle_count_available';
    case Received = 'received';
    case Restock = 'restock';
    case Damaged = 'damaged';
    case Shrinkage = 'shrinkage';
    case MovementCreated = 'movement_created';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Correction => 'Correction',
            self::CycleCount => 'Count',
            self::Received => 'Received',
            self::Restock => 'Restock',
            self::Damaged => 'Damaged',
            self::Shrinkage => 'Shrinkage',
            self::MovementCreated => 'Moved between locations',
            self::Other => 'Other',
        };
    }
}
