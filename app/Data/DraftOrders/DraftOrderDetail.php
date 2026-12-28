<?php

namespace App\Data\DraftOrders;

use App\Helpers\AdminUrl;
use App\Helpers\Gid;
use App\Helpers\Money;

final readonly class DraftOrderDetail
{
    /**
     * @param  list<array{title: string, sku: ?string, quantity: int, totalLabel: string}>  $lineItems
     */
    public function __construct(
        public string $id,
        public string $gid,
        public string $name,
        public string $status,
        public ?string $customerName,
        public ?string $invoiceUrl,
        public string $subtotal,
        public string $discount,
        public string $shipping,
        public string $tax,
        public string $total,
        public array $lineItems,
        public ?string $orderId,
        public ?string $orderName,
        public ?string $orderAdminUrl,
        public string $adminUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $id = Gid::id($node['id']);
        $orderId = isset($node['order']['id']) ? Gid::id($node['order']['id']) : null;

        return new self(
            id: $id,
            gid: $node['id'],
            name: $node['name'],
            status: $node['status'],
            customerName: $node['customer']['displayName'] ?? null,
            invoiceUrl: $node['invoiceUrl'] ?? null,
            subtotal: Money::fromSet($node['subtotalPriceSet']['shopMoney']),
            discount: Money::fromSet($node['totalDiscountsSet']['shopMoney']),
            shipping: Money::fromSet($node['totalShippingPriceSet']['shopMoney']),
            tax: Money::fromSet($node['totalTaxSet']['shopMoney']),
            total: Money::fromSet($node['totalPriceSet']['shopMoney']),
            lineItems: array_map(fn (array $item): array => [
                'title' => $item['name'],
                'sku' => $item['sku'],
                'quantity' => $item['quantity'],
                'totalLabel' => Money::fromSet($item['discountedTotalSet']['shopMoney']),
            ], $node['lineItems']['nodes']),
            orderId: $orderId,
            orderName: $node['order']['name'] ?? null,
            orderAdminUrl: $orderId === null ? null : AdminUrl::order($orderId),
            adminUrl: AdminUrl::draftOrder($id),
        );
    }

    /**
     * Open drafts can be invoiced or completed; completed ones link to their order.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'COMPLETED';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'OPEN' => 'Open',
            'INVOICE_SENT' => 'Invoice sent',
            'COMPLETED' => 'Completed',
            default => $this->status,
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            'COMPLETED' => 'success',
            'INVOICE_SENT' => 'info',
            default => 'warning',
        };
    }
}
