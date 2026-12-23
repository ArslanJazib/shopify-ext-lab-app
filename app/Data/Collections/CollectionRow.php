<?php

namespace App\Data\Collections;

use App\Helpers\AdminUrl;
use App\Helpers\Gid;

final readonly class CollectionRow
{
    public function __construct(
        public string $id,
        public string $title,
        public string $type,
        public int $productCount,
        public string $adminUrl,
    ) {}

    /**
     * Type is "Smart" when any source has rule conditions, otherwise "Manual".
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $id = Gid::id($node['id']);
        $hasConditions = collect($node['sources'] ?? [])
            ->contains(fn (array $source): bool => ($source['inclusion']['conditions'] ?? []) !== []);

        return new self(
            id: $id,
            title: $node['title'],
            type: $hasConditions ? 'Smart' : 'Manual',
            productCount: (int) ($node['productsCount']['count'] ?? 0),
            adminUrl: AdminUrl::collection($id),
        );
    }
}
