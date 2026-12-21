<?php

namespace App\Enums\Products;

use App\Enums\Concerns\HasOptions;

enum ProductStatus: string
{
    use HasOptions;

    case Active = 'ACTIVE';
    case Draft = 'DRAFT';
    case Archived = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Draft => 'Draft',
            self::Archived => 'Archived',
        };
    }

    public function tone(): string
    {
        return $this === self::Active ? 'success' : 'neutral';
    }

    public function searchValue(): string
    {
        return strtolower($this->value);
    }
}
