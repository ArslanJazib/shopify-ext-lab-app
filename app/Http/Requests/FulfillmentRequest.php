<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class FulfillmentRequest extends FormRequest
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
     * Shopify checks each quantity against what's left to ship and answers with userErrors.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'fulfillmentOrderId' => ['required', 'string', 'starts_with:gid://shopify/FulfillmentOrder/'],
            'lines' => ['required', 'array', 'max:50'],
            'lines.*.id' => ['required', 'string', 'starts_with:gid://shopify/FulfillmentOrderLineItem/'],
            'lines.*.quantity' => ['required', 'integer', 'min:0'],
            'trackingNumber' => ['nullable', 'string', 'max:255'],
            'trackingCompany' => ['nullable', 'string', 'max:255'],
            'trackingUrl' => ['nullable', 'url', 'max:2000'],
            'notifyCustomer' => ['nullable', 'boolean'],
        ];
    }

    /**
     * At least one line must have a quantity above 0; partial fulfillment is allowed.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $quantities = array_column((array) $this->input('lines', []), 'quantity');

                if (array_sum(array_map(intval(...), $quantities)) < 1) {
                    $validator->errors()->add('lines', 'Choose at least one item to fulfill.');
                }
            },
        ];
    }

    /**
     * The FulfillmentInput for fulfillmentCreate, with only the lines being shipped now.
     *
     * @return array{lineItemsByFulfillmentOrder: list<array{fulfillmentOrderId: string, fulfillmentOrderLineItems: list<array{id: string, quantity: int}>}>, notifyCustomer: bool, trackingInfo?: array<string, string>}
     */
    public function toShopifyInput(): array
    {
        $lines = array_values(array_filter(
            array_map(fn (array $line): array => ['id' => $line['id'], 'quantity' => (int) $line['quantity']], $this->validated('lines')),
            fn (array $line): bool => $line['quantity'] > 0,
        ));

        $input = [
            'lineItemsByFulfillmentOrder' => [[
                'fulfillmentOrderId' => $this->validated('fulfillmentOrderId'),
                'fulfillmentOrderLineItems' => $lines,
            ]],
            'notifyCustomer' => $this->boolean('notifyCustomer'),
        ];

        $tracking = array_filter([
            'number' => $this->validated('trackingNumber'),
            'company' => $this->validated('trackingCompany'),
            'url' => $this->validated('trackingUrl'),
        ]);

        return $tracking === [] ? $input : $input + ['trackingInfo' => $tracking];
    }
}
