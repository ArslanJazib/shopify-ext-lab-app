<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class VariantBulkStoreRequest extends FormRequest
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
     * The form has a few blank rows; drop the ones left empty before validating.
     */
    protected function prepareForValidation(): void
    {
        $rows = array_values(array_filter(
            (array) $this->input('variants', []),
            fn (mixed $row): bool => is_array($row) && (filled($row['optionValue'] ?? null) || filled($row['price'] ?? null)),
        ));

        $this->merge(['variants' => $rows]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'optionName' => ['required', 'string', 'max:50'],
            'variants' => ['required', 'array', 'min:1', 'max:50'],
            'variants.*.optionValue' => ['required', 'string', 'max:255', 'distinct'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return list<array{optionValues: list<array{optionName: string, name: string}>, price: string}>
     */
    public function toShopifyVariants(string $optionName): array
    {
        return array_map(fn (array $row): array => [
            'optionValues' => [['optionName' => $optionName, 'name' => trim($row['optionValue'])]],
            'price' => number_format((float) $row['price'], 2, '.', ''),
        ], $this->validated('variants'));
    }
}
