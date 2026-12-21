<?php

namespace App\Data;

final readonly class Page
{
    /**
     * @param  array<int, mixed>  $rows
     */
    public function __construct(
        public array $rows,
        public int $matchingCount,
        public bool $hasNext,
        public bool $hasPrevious,
        public ?string $startCursor,
        public ?string $endCursor,
    ) {}

    /**
     * Build a page from a GraphQL connection, mapping every node with the given mapper.
     *
     * @param  array{nodes: array<int, array<string, mixed>>, pageInfo: array{hasNextPage: bool, hasPreviousPage: bool, startCursor: ?string, endCursor: ?string}}  $connection
     */
    public static function fromConnection(array $connection, int $count, callable $mapper): self
    {
        $info = $connection['pageInfo'];

        return new self(
            rows: array_map($mapper, $connection['nodes']),
            matchingCount: $count,
            hasNext: $info['hasNextPage'],
            hasPrevious: $info['hasPreviousPage'],
            startCursor: $info['startCursor'],
            endCursor: $info['endCursor'],
        );
    }

    public function isEmpty(): bool
    {
        return $this->rows === [];
    }

    public function shown(): int
    {
        return count($this->rows);
    }
}
