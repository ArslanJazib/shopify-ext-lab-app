<?php

namespace App\Http\Requests\Proxy;

use App\Helpers\ProxyResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreQuoteRequest extends FormRequest
{
    /**
     * The hidden field people never see. Bots fill it in. The name must not be one that
     * browsers autofill (such as "website"), or real customers would be taken for bots.
     */
    public const string HONEYPOT = 'extra_details';

    /**
     * The auth.proxy middleware has already verified the signature.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The honeypot isn't listed: isSpam() handles it without telling the bot.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'productId' => ['required', 'integer', 'min:1'],
            'variantId' => ['nullable', 'integer', 'min:1'],
            'productTitle' => ['required', 'string', 'max:191'],
            'quantity' => ['required', 'integer', 'between:1,9999'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Always JSON. The default redirects back with errors in the session, which doesn't exist here.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(ProxyResponse::json('Please check the form.', $validator->errors()->toArray(), 422));
    }

    /**
     * Whether the honeypot field was filled in.
     */
    public function isSpam(): bool
    {
        return $this->filled(self::HONEYPOT);
    }

    /**
     * The logged-in customer, or null for a guest (Shopify sends an empty value).
     *
     * Read from the query, never input(): only the query string is signed, and input()
     * would accept a value sent in the form.
     */
    public function customerId(): ?int
    {
        $id = $this->query('logged_in_customer_id');

        return is_string($id) && ctype_digit($id) ? (int) $id : null;
    }
}
