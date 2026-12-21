<?php

namespace App\Helpers;

/**
 * A tiny builder for Shopify's search query syntax.
 */
class SearchQuery
{
    /**
     * @var list<string>
     */
    private array $parts = [];

    public function where(string $field, ?string $value): self
    {
        if ($value === null || $value === '') {
            return $this;
        }

        if (str_contains($value, ' ')) {
            $value = "'{$value}'";
        }

        $this->parts[] = "{$field}:{$value}";

        return $this;
    }

    public function contains(string $field, ?string $value): self
    {
        if ($value === null || $value === '') {
            return $this;
        }

        $this->parts[] = "{$field}:*{$value}*";

        return $this;
    }

    public function range(string $field, string $operator, string|int|float $value): self
    {
        $this->parts[] = "{$field}:{$operator}{$value}";

        return $this;
    }

    public function raw(?string $clause): self
    {
        if ($clause !== null && $clause !== '') {
            $this->parts[] = $clause;
        }

        return $this;
    }

    public function toString(): ?string
    {
        return $this->parts === [] ? null : implode(' ', $this->parts);
    }
}
