<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class Gid
{
    /**
     * Extract the numeric id from a Shopify GID ('gid://shopify/Product/123' → '123').
     */
    public static function id(string $gid): string
    {
        return Str::afterLast($gid, '/');
    }

    /**
     * Build a Shopify GID from a resource type and id.
     */
    public static function make(string $type, string|int $id): string
    {
        return "gid://shopify/{$type}/{$id}";
    }
}
