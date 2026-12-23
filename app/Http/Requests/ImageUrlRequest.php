<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class ImageUrlRequest extends FormRequest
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
            'url' => ['required', 'url', 'starts_with:https://', 'max:2048'],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }
}
