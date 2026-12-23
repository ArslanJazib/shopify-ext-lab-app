<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Thrown when a Shopify mutation succeeds as a request but returns "userErrors"
 * (for example a blank title), so they can be shown under the form fields.
 */
class ShopifyUserErrorException extends RuntimeException
{
    /**
     * @param  list<array{field?: ?list<string>, message: string, code?: ?string, elementKey?: ?string}>  $userErrors
     */
    public function __construct(
        public readonly string $operation,
        public readonly array $userErrors,
    ) {
        parent::__construct("Shopify returned user errors for [{$operation}].");
    }

    /**
     * Convert to a ValidationException so Laravel redirects back with the errors and old input.
     *
     * The last part of each error's field path picks the form field (["product", "title"] → "title"),
     * renamed through $fieldMap when the form uses a different name. Errors without a field go under "general".
     *
     * @param  array<string, string>  $fieldMap
     */
    public function toValidationException(array $fieldMap = []): ValidationException
    {
        $messages = [];

        foreach ($this->userErrors as $error) {
            $field = $error['field'] ?? [];
            $shopifyField = $error['elementKey'] ?? (is_array($field) && $field !== [] ? end($field) : null);
            $formField = $shopifyField === null ? 'general' : ($fieldMap[$shopifyField] ?? $shopifyField);

            $messages[$formField][] = $error['message'];
        }

        return ValidationException::withMessages($messages);
    }

    /**
     * Whether any user error has one of the given codes (requires "code" in the mutation's userErrors).
     */
    public function hasCode(string ...$codes): bool
    {
        foreach ($this->userErrors as $error) {
            if (in_array($error['code'] ?? null, $codes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extra log context added when the exception is reported.
     *
     * @return array{operation: string, errors: list<array<string, mixed>>}
     */
    public function context(): array
    {
        return [
            'operation' => $this->operation,
            'errors' => $this->userErrors,
        ];
    }
}
