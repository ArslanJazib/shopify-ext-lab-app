<?php

namespace App\Data\Customers;

use App\Data\Orders\OrderRow;
use Carbon\Carbon;

final readonly class CustomerDetail
{
    /**
     * @param  list<string>  $tags
     * @param  list<OrderRow>  $recentOrders
     */
    public function __construct(
        public CustomerRow $row,
        public string $gid,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $phone,
        public array $tags,
        public ?string $registrationField,
        public string $customerSince,
        public array $recentOrders,
    ) {}

    /**
     * Map a node returned by customers/Show, reusing CustomerRow and OrderRow.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        return new self(
            row: CustomerRow::fromNode($node),
            gid: $node['id'],
            firstName: $node['firstName'],
            lastName: $node['lastName'],
            phone: $node['defaultPhoneNumber']['phoneNumber'] ?? null,
            tags: $node['tags'],
            registrationField: $node['registrationField']['value'] ?? null,
            customerSince: Carbon::parse($node['createdAt'])->format('M j, Y'),
            recentOrders: array_map(OrderRow::fromNode(...), $node['orders']['nodes']),
        );
    }
}
