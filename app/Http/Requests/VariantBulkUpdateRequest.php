<?php

namespace App\Http\Requests;

use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class VariantBulkUpdateRequest extends FormRequest
{
    use RedirectsWithSessionToken;

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Each row also sends the values shown when the page loaded (originalPrice, originalSku).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'variants' => ['required', 'array'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.sku' => ['nullable', 'string', 'max:255'],
            'variants.*.originalPrice' => ['nullable', 'numeric'],
            'variants.*.originalSku' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Only the variants whose price or SKU changed: fewer writes.
     *
     * @return list<array{id: string, price: string, inventoryItem: array{sku: string}}>
     */
    public function toShopifyVariants(): array
    {
        $changed = [];

        foreach ($this->validated('variants') as $id => $row) {
            $price = number_format((float) $row['price'], 2, '.', '');
            $sku = (string) ($row['sku'] ?? '');

            if ($price === number_format((float) ($row['originalPrice'] ?? 0), 2, '.', '') && $sku === (string) ($row['originalSku'] ?? '')) {
                continue;
            }

            $changed[] = [
                'id' => Gid::make('ProductVariant', $id),
                'price' => $price,
                'inventoryItem' => ['sku' => $sku],
            ];
        }

        return $changed;
    }

    public function hasChanges(): bool
    {
        return $this->toShopifyVariants() !== [];
    }
}
