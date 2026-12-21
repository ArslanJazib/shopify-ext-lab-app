<?php

namespace App\Enums\Products;

use App\Enums\Concerns\HasOptions;

enum ProductSort: string
{
    use HasOptions;

    case UpdatedDesc = 'updated_desc';
    case TitleAsc = 'title_asc';
    case TitleDesc = 'title_desc';
    case InventoryAsc = 'inventory_asc';
    case InventoryDesc = 'inventory_desc';
    case CreatedDesc = 'created_desc';

    public function sortKey(): string
    {
        return match ($this) {
            self::UpdatedDesc => 'UPDATED_AT',
            self::CreatedDesc => 'CREATED_AT',
            self::TitleAsc, self::TitleDesc => 'TITLE',
            self::InventoryAsc, self::InventoryDesc => 'INVENTORY_TOTAL',
        };
    }

    public function reverse(): bool
    {
        return str_ends_with($this->name, 'Desc');
    }

    public function label(): string
    {
        return match ($this) {
            self::UpdatedDesc => 'Last updated',
            self::TitleAsc => 'Title A–Z',
            self::TitleDesc => 'Title Z–A',
            self::InventoryAsc => 'Inventory: Low to high',
            self::InventoryDesc => 'Inventory: High to low',
            self::CreatedDesc => 'Newest',
        };
    }

    public static function default(): self
    {
        return self::UpdatedDesc;
    }
}
