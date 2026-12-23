<?php

namespace App\Http\Requests;

use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class VariantBulkDestroyRequest extends FormRequest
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
            'variantIds' => ['required', 'array', 'min:1'],
            'variantIds.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return list<string>
     */
    public function variantGids(): array
    {
        return array_map(fn (int|string $id): string => Gid::make('ProductVariant', $id), $this->validated('variantIds'));
    }
}
