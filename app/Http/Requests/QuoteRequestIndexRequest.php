<?php

namespace App\Http\Requests;

use App\Enums\QuoteStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuoteRequestIndexRequest extends FormRequest
{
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
            'status' => ['nullable', Rule::enum(QuoteStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Drop invalid fields instead of failing, so bad values fall back to "all".
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace($validator->valid());
    }

    /**
     * This searches our own table, so cleanSearch() (for Shopify's search syntax) isn't needed.
     */
    public function search(): ?string
    {
        return Str::squish((string) $this->input('q')) ?: null;
    }

    public function status(): ?QuoteStatus
    {
        return QuoteStatus::tryFrom((string) $this->input('status'));
    }

    public function isFiltered(): bool
    {
        return $this->search() !== null || $this->status() !== null;
    }

    /**
     * The filters as URL parameters, for the pagination links.
     *
     * @return array<string, string>
     */
    public function filterQuery(): array
    {
        return array_filter([
            'q' => $this->search(),
            'status' => $this->status()?->value,
        ]);
    }
}
