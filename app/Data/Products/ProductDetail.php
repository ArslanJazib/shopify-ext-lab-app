<?php

namespace App\Data\Products;

use App\Data\SizeGuides\SizeGuide;
use App\Helpers\Gid;
use App\Helpers\Money;

final readonly class ProductDetail
{
    /**
     * @param  list<array{name: string, values: list<string>}>  $options
     * @param  list<array{id: string, title: string, sku: ?string, price: string, priceLabel: string, inventory: ?int, isTracked: bool, swatch: ?string, swatchDigest: ?string}>  $variants
     * @param  list<array{id: string, url: ?string, alt: ?string, status: string}>  $images
     */
    public function __construct(
        public ProductRow $row,
        public string $gid,
        public string $status,
        public string $handle,
        public ?string $productType,
        public string $descriptionHtml,
        public string $createdAt,
        public ?string $imageUrl,
        public ?string $imageAlt,
        public bool $hasOnlyDefaultVariant,
        public array $options,
        public array $variants,
        public array $images,
        public ?SizeGuide $sizeGuide,
    ) {}

    /**
     * Map the node returned by the ProductShow query.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $image = $node['featuredMedia']['preview']['image'] ?? null;
        $sizeGuide = $node['sizeGuide']['reference'] ?? null;

        // Variant prices are plain amounts, so reuse the product's currency.
        $currency = $node['priceRangeV2']['minVariantPrice']['currencyCode'];

        return new self(
            row: ProductRow::fromNode($node),
            gid: $node['id'],
            status: $node['status'],
            handle: $node['handle'],
            productType: $node['productType'] ?: null,
            descriptionHtml: (string) ($node['descriptionHtml'] ?? ''),
            createdAt: $node['createdAt'],
            imageUrl: $image['url'] ?? null,
            imageAlt: $image['altText'] ?? null,
            hasOnlyDefaultVariant: (bool) ($node['hasOnlyDefaultVariant'] ?? true),
            options: array_map(fn (array $option): array => [
                'name' => $option['name'],
                'values' => $option['values'],
            ], $node['options'] ?? []),
            variants: array_map(fn (array $variant): array => [
                'id' => Gid::id($variant['id']),
                'title' => $variant['title'],
                'sku' => $variant['sku'] ?: null,
                'price' => (string) $variant['price'],
                'priceLabel' => Money::format($variant['price'], $currency),
                'inventory' => $variant['inventoryQuantity'] ?? null,
                'isTracked' => (bool) ($variant['inventoryItem']['tracked'] ?? false),
                'swatch' => $variant['swatch']['value'] ?? null,
                'swatchDigest' => $variant['swatch']['compareDigest'] ?? null,
            ], $node['variants']['nodes']),
            images: array_values(array_map(fn (array $media): array => [
                'id' => Gid::id($media['id']),
                'url' => $media['image']['url'] ?? null,
                'alt' => $media['alt'] ?? null,
                'status' => $media['fileStatus'],
            ], array_filter($node['media']['nodes'] ?? [], fn (array $media): bool => isset($media['id'])))),
            sizeGuide: $sizeGuide === null ? null : SizeGuide::fromNode($sizeGuide),
        );
    }

    /**
     * The only variant of a single-variant product, whose price is "the product's price".
     *
     * @return array{id: string, price: string}|null
     */
    public function defaultVariant(): ?array
    {
        return $this->hasOnlyDefaultVariant ? $this->variants[0] ?? null : null;
    }
}
