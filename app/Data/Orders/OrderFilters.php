<?php

namespace App\Data\Orders;

use App\Enums\Orders\FinancialStatus;
use App\Enums\Orders\FulfillmentStatus;
use App\Enums\Orders\OrderSort;
use App\Helpers\SearchQuery;

final readonly class OrderFilters
{
    public OrderSort $sort;

    public function __construct(
        public ?string $q = null,
        public ?FinancialStatus $financialStatus = null,
        public ?FulfillmentStatus $fulfillmentStatus = null,
        ?OrderSort $sort = null,
        public ?string $after = null,
        public ?string $before = null,
    ) {
        $this->sort = $sort ?? OrderSort::default();
    }

    public function isFiltered(): bool
    {
        return $this->q !== null
            || $this->financialStatus !== null
            || $this->fulfillmentStatus !== null;
    }

    public function withCursor(?string $after = null, ?string $before = null): self
    {
        return new self(
            q: $this->q,
            financialStatus: $this->financialStatus,
            fulfillmentStatus: $this->fulfillmentStatus,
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
            'financial' => $this->financialStatus?->value,
            'fulfillment' => $this->fulfillmentStatus?->value,
            'sort' => $this->sort === OrderSort::default() ? null : $this->sort->value,
            'after' => $this->after,
            'before' => $this->before,
        ], fn (?string $value): bool => $value !== null);
    }

    public function searchString(): ?string
    {
        return (new SearchQuery)
            ->raw($this->q)
            ->where('financial_status', $this->financialStatus?->searchValue())
            ->where('fulfillment_status', $this->fulfillmentStatus?->searchValue())
            ->toString();
    }

    /**
     * Variables for the OrderList query.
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
