<?php

namespace App\Data;

final readonly class ShopDetails
{
    public function __construct(
        public string $name,
        public string $domain,
        public ?string $email,
        public string $currency,
        public ?string $plan,
    ) {}

    /**
     * @param  array{name: string, myshopifyDomain: string, email?: ?string, currencyCode: string, plan?: ?array{displayName: ?string}}  $shop
     */
    public static function fromNode(array $shop): self
    {
        return new self(
            name: $shop['name'],
            domain: $shop['myshopifyDomain'],
            email: $shop['email'] ?? null,
            currency: $shop['currencyCode'],
            plan: $shop['plan']['displayName'] ?? null,
        );
    }
}
