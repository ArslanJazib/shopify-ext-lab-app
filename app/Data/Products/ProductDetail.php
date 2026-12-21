<?php

namespace App\Data\Products;

use App\Helpers\Money;

final readonly class ProductDetail
{
    /**
     * @param  list<array{title: string, sku: ?string, priceLabel: string, inventory: ?int}>  $variants
     */
    public function __construct(
        public ProductRow $row,
        public string $handle,
        public ?string $productType,
        public string $createdAt,
        public ?string $imageUrl,
        public ?string $imageAlt,
        public array $variants,
    ) {}

    /**
     * Map the node returned by the ProductShow query.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $image = $node['featuredMedia']['preview']['image'] ?? null;

        // Variant prices are plain amounts, so reuse the product's currency.
        $currency = $node['priceRangeV2']['minVariantPrice']['currencyCode'];

        return new self(
            row: ProductRow::fromNode($node),
            handle: $node['handle'],
            productType: $node['productType'] ?: null,
            createdAt: $node['createdAt'],
            imageUrl: $image['url'] ?? null,
            imageAlt: $image['altText'] ?? null,
            variants: array_map(fn (array $variant): array => [
                'title' => $variant['title'],
                'sku' => $variant['sku'] ?: null,
                'priceLabel' => Money::format($variant['price'], $currency),
                'inventory' => $variant['inventoryQuantity'] ?? null,
            ], $node['variants']['nodes']),
        );
    }
}
