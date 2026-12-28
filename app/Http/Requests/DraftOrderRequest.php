<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used by both "Calculate" (preview) and "Create draft", so the totals preview
 * always matches what gets saved.
 */
class DraftOrderRequest extends FormRequest
{
    use RedirectsWithSessionToken;

    public const array DISCOUNT_TYPES = ['PERCENTAGE' => 'Percentage', 'FIXED_AMOUNT' => 'Fixed amount'];

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop empty line rows before validating, like VariantBulkStoreRequest.
     */
    protected function prepareForValidation(): void
    {
        $lines = array_values(array_filter(
            (array) $this->input('lines', []),
            fn (mixed $line): bool => is_array($line) && filled($line['variantId'] ?? null),
        ));

        $this->merge(['lines' => $lines]);
    }

    /**
     * customerId, lines.*.variantId / quantity, optional discount (type + value)
     * and optional shipping line (title + price).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'customerId' => ['nullable', 'string', 'starts_with:gid://shopify/Customer/'],
            'customerName' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.variantId' => ['required', 'string', 'starts_with:gid://shopify/ProductVariant/', 'distinct'],
            'lines.*.title' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'discountType' => ['nullable', Rule::in(array_keys(self::DISCOUNT_TYPES))],
            'discountValue' => [
                'nullable', 'required_with:discountType', 'numeric', 'gt:0',
                Rule::when($this->input('discountType') === 'PERCENTAGE', ['max:100']),
            ],
            'shippingTitle' => ['nullable', 'required_with:shippingPrice', 'string', 'max:255'],
            'shippingPrice' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one product.',
            'shippingTitle.required_with' => 'Name the shipping method, e.g. "Standard".',
        ];
    }

    /**
     * The DraftOrderInput for draftOrderCalculate and draftOrderCreate. The customer goes in
     * purchasingEntity (DraftOrderInput has no customerId); prices come from the variants.
     *
     * @return array<string, mixed>
     */
    public function toShopifyInput(string $currencyCode): array
    {
        $input = [
            'lineItems' => array_map(fn (array $line): array => [
                'variantId' => $line['variantId'],
                'quantity' => (int) $line['quantity'],
            ], $this->validated('lines')),
        ];

        if ($this->filled('customerId')) {
            $input['purchasingEntity'] = ['customerId' => $this->validated('customerId')];
            $input['useCustomerDefaultAddress'] = true;
        }

        if ($this->filled('discountType')) {
            $input['appliedDiscount'] = [
                'title' => 'Phone order discount',
                'valueType' => $this->validated('discountType'),
                'value' => (float) $this->validated('discountValue'),
            ];
        }

        if ($this->filled('shippingTitle')) {
            $input['shippingLine'] = [
                'title' => $this->validated('shippingTitle'),
                'priceWithCurrency' => [
                    'amount' => number_format((float) $this->validated('shippingPrice'), 2, '.', ''),
                    'currencyCode' => $currencyCode,
                ],
            ];
        }

        return $input;
    }
}
