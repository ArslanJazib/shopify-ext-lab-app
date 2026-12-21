<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a Shopify Admin GraphQL request fails (HTTP error or GraphQL "errors").
 */
class ShopifyApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $operation,
        public readonly ?int $status = null,
        public readonly array $details = [],
    ) {
        parent::__construct("Shopify GraphQL operation [{$operation}] failed.");
    }

    /**
     * Extra log context added when the exception is reported.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'operation' => $this->operation,
            'status' => $this->status,
            'details' => $this->details,
        ];
    }
}
