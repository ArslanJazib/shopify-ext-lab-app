<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create and edit share the same fields, so one request serves both.
 */
class CustomerRequest extends FormRequest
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
     * Shopify refuses a customer with no name, email and phone, so that is checked here
     * first and shown under the email field instead of as a general banner.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'firstName' => ['nullable', 'string', 'max:255'],
            'lastName' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'required_without_all:firstName,lastName,phone'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tags' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required_without_all' => 'Enter a name, email or phone number.',
        ];
    }

    /**
     * The CustomerInput for customerCreate and customerUpdate. Empty fields are sent as null,
     * which clears them on update; an empty tags list clears the tags.
     *
     * @return array<string, mixed>
     */
    public function toShopifyInput(?string $customerGid = null): array
    {
        $input = [
            'firstName' => $this->input('firstName'),
            'lastName' => $this->input('lastName'),
            'email' => $this->input('email'),
            'phone' => $this->input('phone'),
            'tags' => $this->tags(),
        ];

        return $customerGid === null ? $input : ['id' => $customerGid] + $input;
    }

    /**
     * "vip, wholesale , vip" → ['vip', 'wholesale']
     *
     * @return list<string>
     */
    private function tags(): array
    {
        return collect(explode(',', (string) $this->input('tags')))
            ->map(fn (string $tag): string => trim($tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
