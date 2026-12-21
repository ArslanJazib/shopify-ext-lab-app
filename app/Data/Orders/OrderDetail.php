<?php

namespace App\Data\Orders;

use App\Helpers\Money;

final readonly class OrderDetail
{
    /**
     * @param  list<array{title: string, sku: ?string, quantity: int, totalLabel: string}>  $lineItems
     */
    public function __construct(
        public OrderRow $row,
        public string $subtotal,
        public string $shipping,
        public string $tax,
        public array $lineItems,
    ) {}

    /**
     * Map the node returned by the OrderShow query.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        return new self(
            row: OrderRow::fromNode($node),
            subtotal: Money::fromSet($node['subtotalPriceSet']['shopMoney']),
            shipping: Money::fromSet($node['totalShippingPriceSet']['shopMoney']),
            tax: Money::fromSet($node['totalTaxSet']['shopMoney']),
            lineItems: array_map(fn (array $item): array => [
                'title' => $item['title'],
                'sku' => $item['sku'] ?: null,
                'quantity' => $item['quantity'],
                'totalLabel' => Money::fromSet($item['originalTotalSet']['shopMoney']),
            ], $node['lineItems']['nodes']),
        );
    }
}
