<?php

namespace App\Helpers;

class AdminUrl
{
    public static function product(string|int $id): string
    {
        return "shopify://admin/products/{$id}";
    }

    public static function order(string|int $id): string
    {
        return "shopify://admin/orders/{$id}";
    }

    public static function collection(string|int $id): string
    {
        return "shopify://admin/collections/{$id}";
    }

    public static function customer(string|int $id): string
    {
        return "shopify://admin/customers/{$id}";
    }

    public static function draftOrder(string|int $id): string
    {
        return "shopify://admin/draft_orders/{$id}";
    }

    public static function newProduct(): string
    {
        return 'shopify://admin/products/new';
    }
}
