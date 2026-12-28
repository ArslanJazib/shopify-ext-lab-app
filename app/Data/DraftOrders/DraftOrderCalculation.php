<?php

namespace App\Data\DraftOrders;

use App\Helpers\Money;

/**
 * The totals preview from draftOrderCalculate, before anything is saved.
 */
final readonly class DraftOrderCalculation
{
    /**
     * @param  list<array{title: string, quantity: int, totalLabel: string}>  $lineItems
     */
    public function __construct(
        public string $subtotal,
        public ?string $discount,
        public ?string $shipping,
        public string $tax,
        public string $total,
        public array $lineItems,
    ) {}

    /**
     * Discount and shipping are null when they are zero, so the preview leaves them out.
     *
     * @param  array<string, mixed>  $node  the calculatedDraftOrder
     */
    public static function fromNode(array $node): self
    {
        $money = fn (string $key): array => $node[$key]['shopMoney'];
        $unlessZero = fn (string $key): ?string => (float) $money($key)['amount'] > 0 ? Money::fromSet($money($key)) : null;

        return new self(
            subtotal: Money::fromSet($money('subtotalPriceSet')),
            discount: $unlessZero('totalDiscountsSet'),
            shipping: $unlessZero('totalShippingPriceSet'),
            tax: Money::fromSet($money('totalTaxSet')),
            total: Money::fromSet($money('totalPriceSet')),
            lineItems: array_map(fn (array $item): array => [
                'title' => in_array($item['variantTitle'], [null, '', 'Default Title'], true)
                    ? $item['title']
                    : "{$item['title']} — {$item['variantTitle']}",
                'quantity' => $item['quantity'],
                'totalLabel' => Money::fromSet($item['discountedTotalSet']['shopMoney']),
            ], $node['lineItems']),
        );
    }
}
