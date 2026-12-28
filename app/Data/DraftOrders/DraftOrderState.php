<?php

namespace App\Data\DraftOrders;

use Illuminate\Http\Request;

/**
 * What the merchant has picked so far in the "Phone order" builder.
 *
 * It travels in the URL (and in hidden inputs), so the builder needs no JavaScript and no
 * session: "Choose" and "Add" are plain links to the same page with one more thing picked.
 * Titles are only for display; Shopify prices everything from the variant IDs.
 */
final readonly class DraftOrderState
{
    /**
     * @param  list<array{variantId: string, title: string, quantity: int}>  $lines
     */
    public function __construct(
        public ?string $customerId = null,
        public ?string $customerName = null,
        public array $lines = [],
        public ?string $discountType = null,
        public ?string $discountValue = null,
        public ?string $shippingTitle = null,
        public ?string $shippingPrice = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $text = function (string $key) use ($request): ?string {
            $value = $request->input($key);

            return is_string($value) && trim($value) !== '' ? trim($value) : null;
        };

        $lines = [];

        foreach ((array) $request->input('lines', []) as $line) {
            if (is_array($line) && is_string($line['variantId'] ?? null) && $line['variantId'] !== '') {
                $lines[] = [
                    'variantId' => $line['variantId'],
                    'title' => is_string($line['title'] ?? null) ? $line['title'] : '',
                    'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
                ];
            }
        }

        return new self(
            customerId: $text('customerId'),
            customerName: $text('customerName'),
            lines: $lines,
            discountType: $text('discountType'),
            discountValue: $text('discountValue'),
            shippingTitle: $text('shippingTitle'),
            shippingPrice: $text('shippingPrice'),
        );
    }

    public function withCustomer(?string $id, ?string $name): self
    {
        return new self($id, $name, $this->lines, $this->discountType, $this->discountValue, $this->shippingTitle, $this->shippingPrice);
    }

    /**
     * Adding a variant that is already in the order adds one to its quantity.
     */
    public function withVariant(string $id, string $title): self
    {
        $lines = $this->lines;
        $index = array_search($id, array_column($lines, 'variantId'), true);

        if ($index === false) {
            $lines[] = ['variantId' => $id, 'title' => $title, 'quantity' => 1];
        } else {
            $lines[$index]['quantity']++;
        }

        return $this->withLines($lines);
    }

    public function withoutLine(int $index): self
    {
        $lines = $this->lines;
        unset($lines[$index]);

        return $this->withLines(array_values($lines));
    }

    /**
     * URL parameters for links that keep everything picked so far.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_filter([
            'customerId' => $this->customerId,
            'customerName' => $this->customerName,
            'lines' => $this->lines,
            'discountType' => $this->discountType,
            'discountValue' => $this->discountValue,
            'shippingTitle' => $this->shippingTitle,
            'shippingPrice' => $this->shippingPrice,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * @param  list<array{variantId: string, title: string, quantity: int}>  $lines
     */
    private function withLines(array $lines): self
    {
        return new self($this->customerId, $this->customerName, $lines, $this->discountType, $this->discountValue, $this->shippingTitle, $this->shippingPrice);
    }
}
