<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class SizeGuideRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'in:cm,inch'],
            'chart' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * The metaobject's fields, keyed like the definition created in B6.1.
     *
     * @return list<array{key: string, value: string}>
     */
    public function toShopifyFields(): array
    {
        return [
            ['key' => 'name', 'value' => $this->string('name')->trim()->toString()],
            ['key' => 'unit', 'value' => $this->string('unit')->toString()],
            ['key' => 'chart', 'value' => $this->string('chart')->trim()->toString()],
        ];
    }
}
