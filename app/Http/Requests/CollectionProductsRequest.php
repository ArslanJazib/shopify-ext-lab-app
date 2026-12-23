<?php

namespace App\Http\Requests;

use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class CollectionProductsRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'productIds' => ['required', 'array', 'min:1', 'max:100'],
            'productIds.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * CollectionInclusionProductSelectionInput rows (API 2027-01's way to pick products).
     *
     * @return list<array{productId: string}>
     */
    public function selections(): array
    {
        return array_map(
            fn (int|string $id): array => ['productId' => Gid::make('Product', $id)],
            $this->validated('productIds'),
        );
    }
}
