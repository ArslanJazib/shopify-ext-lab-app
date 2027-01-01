<?php

namespace App\Http\Requests;

use App\Enums\QuoteStatus;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuoteStatusRequest extends FormRequest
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
        return ['status' => ['required', Rule::enum(QuoteStatus::class)]];
    }

    public function status(): QuoteStatus
    {
        return QuoteStatus::from($this->validated('status'));
    }
}
