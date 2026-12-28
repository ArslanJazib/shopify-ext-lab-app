<?php

namespace App\Data\Customers;

use App\Helpers\SearchQuery;

final readonly class CustomerFilters
{
    public function __construct(
        public ?string $q = null,
        public ?string $after = null,
        public ?string $before = null,
    ) {}

    public function isFiltered(): bool
    {
        return $this->q !== null;
    }

    public function withCursor(?string $after = null, ?string $before = null): self
    {
        return new self(q: $this->q, after: $after, before: $before);
    }

    /**
     * Query-string parameters for building URLs.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q,
            'after' => $this->after,
            'before' => $this->before,
        ], fn (?string $value): bool => $value !== null);
    }

    /**
     * Free text: Shopify's customer search matches name, email, phone and more.
     */
    public function searchString(): ?string
    {
        return (new SearchQuery)->raw($this->q)->toString();
    }

    /**
     * Variables for the CustomerList query (newest activity first, set in the query).
     *
     * @return array<string, string|int|null>
     */
    public function toVariables(int $perPage): array
    {
        $base = ['query' => $this->searchString()];

        if ($this->before !== null) {
            return $base + ['last' => $perPage, 'before' => $this->before];
        }

        return $base + ['first' => $perPage, 'after' => $this->after];
    }
}
