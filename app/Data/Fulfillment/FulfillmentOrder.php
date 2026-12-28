<?php

namespace App\Data\Fulfillment;

/**
 * One fulfillment order: the items one location still has to ship for an order.
 */
final readonly class FulfillmentOrder
{
    private const array FULFILLABLE_STATUSES = ['OPEN', 'IN_PROGRESS'];

    /**
     * @param  list<array{id: string, title: string, sku: ?string, remainingQuantity: int}>  $lineItems
     */
    public function __construct(
        public string $gid,
        public string $status,
        public string $locationName,
        public array $lineItems,
    ) {}

    /**
     * @param  array{id: string, status: string, assignedLocation: array{name: string}, lineItems: array{nodes: list<array{id: string, productTitle: string, variantTitle: ?string, sku: ?string, remainingQuantity: int}>}}  $node
     */
    public static function fromNode(array $node): self
    {
        return new self(
            gid: $node['id'],
            status: $node['status'],
            locationName: $node['assignedLocation']['name'],
            lineItems: array_map(fn (array $item): array => [
                'id' => $item['id'],
                'title' => in_array($item['variantTitle'], [null, '', 'Default Title'], true)
                    ? $item['productTitle']
                    : "{$item['productTitle']} — {$item['variantTitle']}",
                'sku' => $item['sku'],
                'remainingQuantity' => $item['remainingQuantity'],
            ], $node['lineItems']['nodes']),
        );
    }

    /**
     * Open or in progress, with something left to ship.
     */
    public function canFulfill(): bool
    {
        return in_array($this->status, self::FULFILLABLE_STATUSES, true)
            && array_sum(array_column($this->lineItems, 'remainingQuantity')) > 0;
    }

    public function statusLabel(): string
    {
        return ucfirst(strtolower(str_replace('_', ' ', $this->status)));
    }
}
