<?php

namespace App\Http\Requests;

use App\Data\Products\ProductFilters;
use App\Enums\Products\ProductSort;
use App\Enums\Products\ProductStatus;
use App\Enums\Products\StockFilter;
use App\Http\Requests\Concerns\CleansSearchInput;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'vendor' => ['nullable', 'string', 'max:255'],
            'stock' => ['nullable', Rule::enum(StockFilter::class)],
            'sort' => ['nullable', Rule::enum(ProductSort::class)],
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

    public function filters(): ProductFilters
    {
        return new ProductFilters(
            q: $this->cleanSearch($this->input('q')),
            status: ProductStatus::tryFrom($this->input('status') ?? ''),
            vendor: $this->input('vendor'),
            stock: StockFilter::tryFrom($this->input('stock') ?? ''),
            sort: ProductSort::tryFrom($this->input('sort') ?? '') ?? ProductSort::default(),
            after: $this->input('after'),
            before: $this->input('before'),
        );
    }
}
