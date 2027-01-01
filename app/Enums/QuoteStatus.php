<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How far the merchant has got with a quote request: new → contacted → closed.
 */
enum QuoteStatus: string
{
    use HasOptions;

    case New = 'new';
    case Contacted = 'contacted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Closed => 'Closed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'warning',
            self::Closed => 'neutral',
        };
    }
}
