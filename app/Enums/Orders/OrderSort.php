<?php

namespace App\Enums\Orders;

use App\Enums\Concerns\HasOptions;

enum OrderSort: string
{
    use HasOptions;

    case NewestFirst = 'newest_first';
    case OldestFirst = 'oldest_first';
    case TotalHigh = 'total_high';
    case TotalLow = 'total_low';
    case NumberDesc = 'number_desc';

    public function sortKey(): string
    {
        return match ($this) {
            self::NewestFirst, self::OldestFirst => 'PROCESSED_AT',
            self::TotalHigh, self::TotalLow => 'TOTAL_PRICE',
            self::NumberDesc => 'ORDER_NUMBER',
        };
    }

    public function reverse(): bool
    {
        return match ($this) {
            self::NewestFirst, self::TotalHigh, self::NumberDesc => true,
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NewestFirst => 'Newest first',
            self::OldestFirst => 'Oldest first',
            self::TotalHigh => 'Total high–low',
            self::TotalLow => 'Total low–high',
            self::NumberDesc => 'Number descending',
        };
    }

    public static function default(): self
    {
        return self::NewestFirst;
    }
}
