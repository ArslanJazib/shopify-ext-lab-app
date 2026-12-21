<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait CleansSearchInput
{
    /**
     * Strip Shopify search-syntax characters, collapse whitespace and cap the length.
     */
    protected function cleanSearch(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = str_replace(['"', "'", '(', ')', '*', '\\'], '', $value);
        $cleaned = Str::limit(Str::squish($cleaned), 100, '');

        return $cleaned === '' ? null : $cleaned;
    }
}
