<?php

namespace App\Data\Products;

use App\Enums\Products\ProductStatus;
use App\Helpers\AdminUrl;
use App\Helpers\Gid;
use App\Helpers\Money;
use Illuminate\Support\Str;

final readonly class ProductRow
{
    public function __construct(
        public string $id,
        public string $title,
        public string $statusLabel,
        public string $statusTone,
        public string $vendor,
        public string $inventoryLabel,
        public bool   $isTracked,
        public bool   $isOutOfStock,
        public string $priceLabel,
        public string $adminUrl,
    ) {}

    /**
     * Map a node returned by the ProductRow fragment.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $id = Gid::id($node['id']);
        $rawStatus = (string) ($node['status'] ?? '');
        $status = ProductStatus::tryFrom($rawStatus);

        $isTracked = (bool) $node['tracksInventory'];
        $inventory = (int) ($node['totalInventory'] ?? 0);
        $isOutOfStock = $isTracked && $inventory <= 0;

        $inventoryLabel = match (true) {
            ! $isTracked => 'Untracked',
            $isOutOfStock => 'Out of stock',
            default => "{$inventory} in stock",
        };

        return new self(
            id: $id,
            title: $node['title'],
            statusLabel: $status?->label() ?? Str::headline(strtolower($rawStatus)),
            statusTone: $status?->tone() ?? 'neutral',
            vendor: (string) ($node['vendor'] ?? ''),
            inventoryLabel: $inventoryLabel,
            isTracked: $isTracked,
            isOutOfStock: $isOutOfStock,
            priceLabel: Money::fromSet($node['priceRangeV2']['minVariantPrice']),
            adminUrl: AdminUrl::product($id),
        );
    }
}
