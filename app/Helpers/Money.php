<?php

namespace App\Helpers;

class Money
{
    /**
     * Format an amount as "USD 1,234.50".
     */
    public static function format(string|float $amount, string $currency): string
    {
        return $currency.' '.number_format((float) $amount, 2);
    }

    /**
     * Format a MoneyV2 array returned by Shopify.
     *
     * @param  array{amount: string|float, currencyCode: string}  $moneySet
     */
    public static function fromSet(array $moneySet): string
    {
        return self::format($moneySet['amount'], $moneySet['currencyCode']);
    }
}
