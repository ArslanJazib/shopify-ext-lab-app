<?php

namespace App\Http\Requests;

use App\Enums\Products\ProductStatus;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductUpdateRequest extends FormRequest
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
     * Same rules as ProductStoreRequest, except the price: only single-variant products
     * have a price field (with their default variant's id and the price shown).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'productType' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ProductStatus::class)->only([ProductStatus::Active, ProductStatus::Draft])],
            'defaultVariantId' => ['nullable', 'integer'],
            'price' => ['nullable', 'required_with:defaultVariantId', 'numeric', 'min:0'],
            'originalPrice' => ['nullable', 'numeric'],
        ];
    }

    /**
     * @return array{id: string, title: string, descriptionHtml: string, vendor: string, productType: string, status: string}
     */
    public function toShopifyInput(string $productGid): array
    {
        return [
            'id' => $productGid,
            'title' => $this->string('title')->toString(),
            'descriptionHtml' => $this->string('description')->toString(),
            'vendor' => $this->string('vendor')->toString(),
            'productType' => $this->string('productType')->toString(),
            'status' => $this->string('status')->toString(),
        ];
    }

    /**
     * The price as a string with 2 decimals, the format Shopify's Money input expects.
     */
    public function price(): string
    {
        return number_format((float) $this->input('price'), 2, '.', '');
    }

    public function priceChanged(): bool
    {
        return $this->filled('defaultVariantId')
            && $this->price() !== number_format((float) $this->input('originalPrice'), 2, '.', '');
    }
}
