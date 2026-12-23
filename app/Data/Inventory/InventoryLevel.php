<?php

namespace App\Data\Inventory;

use App\Helpers\Gid;

final readonly class InventoryLevel
{
    public function __construct(
        public string $locationId,
        public string $locationGid,
        public string $locationName,
        public int $available,
        public int $onHand,
    ) {}

    /**
     * Map an InventoryLocationItem node (API 2027-01 replaced inventoryLevels.quantities with it).
     *
     * @param  array{location: array{id: string, name: string}, available: ?int, onHand: ?int}  $node
     */
    public static function fromNode(array $node): self
    {
        return new self(
            locationId: Gid::id($node['location']['id']),
            locationGid: $node['location']['id'],
            locationName: $node['location']['name'],
            available: (int) ($node['available'] ?? 0),
            onHand: (int) ($node['onHand'] ?? 0),
        );
    }
}
