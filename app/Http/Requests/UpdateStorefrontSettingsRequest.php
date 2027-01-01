<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStorefrontSettingsRequest extends FormRequest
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
            'quoteButtonText' => ['required', 'string', 'max:50'],
            'showPrices' => ['boolean'],
        ];
    }

    /**
     * An unticked checkbox isn't sent at all, so boolean() reads that as false.
     *
     * @return array{quoteButtonText: string, showPrices: bool}
     */
    public function settings(): array
    {
        return [
            'quoteButtonText' => $this->validated('quoteButtonText'),
            'showPrices' => $this->boolean('showPrices'),
        ];
    }
}
