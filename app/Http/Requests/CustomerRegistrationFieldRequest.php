<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRegistrationFieldRequest extends FormRequest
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
            'registrationField' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * An empty value means "remove the field": metafieldsDelete instead of metafieldsSet.
     */
    public function isClearing(): bool
    {
        return ! $this->filled('registrationField');
    }

    /**
     * The metafield identifier (owner, namespace, key) from config('shopify.registration_field').
     *
     * @return array{ownerId: string, namespace: string, key: string}
     */
    public function identifier(string $customerGid): array
    {
        return [
            'ownerId' => $customerGid,
            'namespace' => config('shopify.registration_field.namespace'),
            'key' => config('shopify.registration_field.key'),
        ];
    }

    /**
     * The metafieldsSet input for this customer.
     *
     * @return list<array<string, string>>
     */
    public function toMetafields(string $customerGid): array
    {
        return [$this->identifier($customerGid) + [
            'type' => config('shopify.registration_field.type'),
            'value' => $this->string('registrationField')->trim()->toString(),
        ]];
    }
}
