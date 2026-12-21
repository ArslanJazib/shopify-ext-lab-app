<?php

namespace App\Http\Requests;

use App\Data\Orders\OrderFilters;
use App\Enums\Orders\FinancialStatus;
use App\Enums\Orders\FulfillmentStatus;
use App\Enums\Orders\OrderSort;
use App\Http\Requests\Concerns\CleansSearchInput;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
{
    use CleansSearchInput;

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'financial' => ['nullable', Rule::enum(FinancialStatus::class)],
            'fulfillment' => ['nullable', Rule::enum(FulfillmentStatus::class)],
            'sort' => ['nullable', Rule::enum(OrderSort::class)],
            'after' => ['nullable', 'string', 'max:500'],
            'before' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Drop invalid fields instead of failing, so bad values fall back to defaults.
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace($validator->valid());
    }

    public function filters(): OrderFilters
    {
        return new OrderFilters(
            q: $this->cleanSearch($this->input('q')),
            financialStatus: FinancialStatus::tryFrom($this->input('financial') ?? ''),
            fulfillmentStatus: FulfillmentStatus::tryFrom($this->input('fulfillment') ?? ''),
            sort: OrderSort::tryFrom($this->input('sort') ?? '') ?? OrderSort::default(),
            after: $this->input('after'),
            before: $this->input('before'),
        );
    }
}
