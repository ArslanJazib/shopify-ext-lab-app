<?php

namespace App\Data\Customers;

use App\Helpers\AdminUrl;
use App\Helpers\Gid;
use App\Helpers\Money;

final readonly class CustomerRow
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $email,
        public int $ordersCount,
        public string $amountSpentLabel,
        public string $adminUrl,
    ) {}

    /**
     * Map a node returned by the CustomerRow fragment.
     *
     * numberOfOrders is an UnsignedInt64, which GraphQL sends as a string.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $id = Gid::id($node['id']);

        return new self(
            id: $id,
            name: $node['displayName'],
            email: $node['defaultEmailAddress']['emailAddress'] ?? null,
            ordersCount: (int) $node['numberOfOrders'],
            amountSpentLabel: Money::fromSet($node['amountSpent']),
            adminUrl: AdminUrl::customer($id),
        );
    }
}
