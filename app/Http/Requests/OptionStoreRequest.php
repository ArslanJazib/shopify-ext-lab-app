<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class OptionStoreRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:50'],
            'values' => ['required', 'string', 'max:1000'],
            'createVariants' => ['boolean'],
        ];
    }

    /**
     * Trimmed, unique, non-empty option values from the comma-separated input.
     *
     * @return list<string>
     */
    public function values(): array
    {
        return collect(explode(',', $this->string('values')->toString()))
            ->map(fn (string $value): string => trim($value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * CREATE makes a variant per value; LEAVE_AS_IS only adds the option.
     */
    public function variantStrategy(): string
    {
        return $this->boolean('createVariants') ? 'CREATE' : 'LEAVE_AS_IS';
    }
}
