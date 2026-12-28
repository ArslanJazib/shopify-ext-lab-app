<?php

namespace App\Data;

use App\Data\Orders\OrderRow;

final readonly class DashboardSummary
{
    /**
     * @param  list<OrderRow>  $recentOrders
     */
    public function __construct(
        public string $shopName,
        public int $totalProducts,
        public int $activeProducts,
        public int $totalOrders,
        public int $unfulfilledOrders,
        public int $ordersToday,
        public array $recentOrders,
    ) {}

    /**
     * Build the summary from the aliased fields of the DashboardSummary query.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromData(array $data): self
    {
        return new self(
            shopName: $data['shop']['name'],
            totalProducts: $data['allProducts']['count'],
            activeProducts: $data['activeProducts']['count'],
            totalOrders: $data['allOrders']['count'],
            unfulfilledOrders: $data['unfulfilledOrders']['count'],
            ordersToday: $data['ordersToday']['count'],
            recentOrders: array_map(OrderRow::fromNode(...), $data['recentOrders']['nodes']),
        );
    }
}
