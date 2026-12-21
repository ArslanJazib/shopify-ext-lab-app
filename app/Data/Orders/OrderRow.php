<?php

namespace App\Data\Orders;

use App\Enums\Orders\FinancialStatus;
use App\Enums\Orders\FulfillmentStatus;
use App\Helpers\AdminUrl;
use App\Helpers\Gid;
use App\Helpers\Money;
use Carbon\Carbon;
use Illuminate\Support\Str;

final readonly class OrderRow
{
    public function __construct(
        public string $id,
        public string $name,
        public string $date,
        public string $customer,
        public string $totalLabel,
        public string $financialLabel,
        public string $financialTone,
        public string $fulfillmentLabel,
        public string $fulfillmentTone,
        public string $adminUrl,
    ) {}

    /**
     * Map a node returned by the OrderRow fragment.
     *
     * @param  array<string, mixed>  $node
     */
    public static function fromNode(array $node): self
    {
        $id = Gid::id($node['id']);

        $rawFinancial = (string) ($node['displayFinancialStatus'] ?? '');
        $financial = FinancialStatus::tryFrom($rawFinancial);

        $rawFulfillment = (string) ($node['displayFulfillmentStatus'] ?? '');
        $fulfillment = FulfillmentStatus::tryFrom($rawFulfillment);

        return new self(
            id: $id,
            name: $node['name'],
            date: Carbon::parse($node['processedAt'])->format('M j, Y'),
            customer: $node['customer']['displayName'] ?? 'No customer',
            totalLabel: Money::fromSet($node['totalPriceSet']['shopMoney']),
            financialLabel: $financial?->label() ?? Str::headline(strtolower($rawFinancial)),
            financialTone: $financial?->tone() ?? 'neutral',
            fulfillmentLabel: $fulfillment?->label() ?? Str::headline(strtolower($rawFulfillment)),
            fulfillmentTone: $fulfillment?->tone() ?? 'neutral',
            adminUrl: AdminUrl::order($id),
        );
    }
}
