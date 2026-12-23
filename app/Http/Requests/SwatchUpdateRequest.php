<?php

namespace App\Http\Requests;

use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class SwatchUpdateRequest extends FormRequest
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
     * Keyed by variant id: the picked colour, the colour shown on load, and its compareDigest.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'swatch' => ['required', 'array'],
            'swatch.*' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'swatchOriginal' => ['array'],
            'swatchOriginal.*' => ['nullable', 'string'],
            'swatchDigest' => ['array'],
            'swatchDigest.*' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['swatch.*.regex' => 'Use a colour like #1a2b3c.'];
    }

    /**
     * One metafieldsSet input per variant whose colour changed. The compareDigest makes
     * Shopify refuse the write if someone else changed the colour since the page loaded.
     *
     * @return list<array<string, string>>
     */
    public function toMetafields(): array
    {
        $config = config('shopify.swatch');
        $metafields = [];

        foreach ($this->validated('swatch') as $variantId => $color) {
            $color = strtolower((string) $color);

            if ($color === '' || $color === strtolower((string) $this->input("swatchOriginal.{$variantId}"))) {
                continue;
            }

            $metafields[] = array_filter([
                'ownerId' => Gid::make('ProductVariant', $variantId),
                'namespace' => $config['namespace'],
                'key' => $config['key'],
                'type' => $config['type'],
                'value' => $color,
                'compareDigest' => $this->input("swatchDigest.{$variantId}"),
            ], fn (?string $value): bool => filled($value));
        }

        return $metafields;
    }
}
