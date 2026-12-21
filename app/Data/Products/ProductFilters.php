<?php

namespace App\Data\Products;

use App\Enums\Products\ProductSort;
use App\Enums\Products\ProductStatus;
use App\Enums\Products\StockFilter;
use App\Helpers\SearchQuery;

final readonly class ProductFilters
{
    public ProductSort $sort;

    public function __construct(
        public ?string $q = null,
        public ?ProductStatus $status = null,
        public ?string $vendor = null,
        public ?StockFilter $stock = null,
        ?ProductSort $sort = null,
        public ?string $after = null,
        public ?string $before = null,
    ) {
        $this->sort = $sort ?? ProductSort::default();
    }

    public function isFiltered(): bool
    {
        return $this->q !== null
            || $this->status !== null
            || $this->vendor !== null
            || $this->stock !== null;
    }

    public function withCursor(?string $after = null, ?string $before = null): self
    {
        return new self(
            q: $this->q,
            status: $this->status,
            vendor: $this->vendor,
            stock: $this->stock,
            sort: $this->sort,
            after: $after,
            before: $before,
        );
    }

    /**
     * Query-string parameters for building URLs; the default sort is left out.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q,
            'status' => $this->status?->value,
            'vendor' => $this->vendor,
            'stock' => $this->stock?->value,
            'sort' => $this->sort === ProductSort::default() ? null : $this->sort->value,
            'after' => $this->after,
            'before' => $this->before,
        ], fn (?string $value): bool => $value !== null);
    }

    public function searchString(): ?string
    {
        return (new SearchQuery)
            ->contains('title', $this->q)
            ->where('status', $this->status?->searchValue())
            ->where('vendor', $this->vendor)
            ->raw($this->stock?->searchClause())
            ->toString();
    }

    /**
     * Variables for the ProductList query.
     *
     * @return array<string, string|int|bool|null>
     */
    public function toVariables(int $perPage): array
    {
        $base = [
            'query' => $this->searchString(),
            'sortKey' => $this->sort->sortKey(),
            'reverse' => $this->sort->reverse(),
        ];

        if ($this->before !== null) {
            return $base + ['last' => $perPage, 'before' => $this->before];
        }

        return $base + ['first' => $perPage, 'after' => $this->after];
    }
}
