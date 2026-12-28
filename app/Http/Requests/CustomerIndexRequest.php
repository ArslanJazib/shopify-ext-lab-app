<?php

namespace App\Http\Requests;

use App\Data\Customers\CustomerFilters;
use App\Http\Requests\Concerns\CleansSearchInput;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CustomerIndexRequest extends FormRequest
{
    use CleansSearchInput;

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
            'after' => ['nullable', 'string', 'max:500'],
            'before' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Drop invalid fields instead of failing, so bad values fall back to defaults.
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace($validator->valid());
    }

    public function filters(): CustomerFilters
    {
        return new CustomerFilters(
            q: $this->cleanSearch($this->input('q')),
            after: $this->input('after'),
            before: $this->input('before'),
        );
    }
}
