<?php

namespace App\Services;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use Gnikyt\BasicShopifyAPI\ResponseAccess;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * Runs the .graphql operations stored in resources/graphql against the Admin API.
 */
class ShopifyGraphQL
{
    /**
     * @var array<string, string>
     */
    private array $loaded = [];

    /**
     * Run an operation such as 'products/List' and return its "data" payload.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     *
     * @throws ShopifyApiException
     */
    public function run(ShopModel $shop, string $operation, array $variables = []): array
    {
        $response = $shop->api()->graph($this->document($operation), $variables);
        $body = $this->toArray($response['body'] ?? null);

        if ($response['errors'] || ! isset($body['data'])) {
            throw new ShopifyApiException(
                operation: $operation,
                status: $response['status'] ?? null,
                details: $this->toArray($response['errors'] === true ? ($response['body'] ?? null) : $response['errors']),
            );
        }

        return $body['data'];
    }

    /**
     * Run a mutation such as 'products/Create' and return its payload (e.g. data.productCreate).
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     *
     * @throws ShopifyApiException when the request fails or the payload is missing
     * @throws ShopifyUserErrorException when Shopify rejects the input (userErrors)
     */
    public function mutate(ShopModel $shop, string $operation, array $variables, string $payloadKey): array
    {
        $payload = $this->run($shop, $operation, $variables)[$payloadKey] ?? null;

        if (! is_array($payload)) {
            throw new ShopifyApiException(
                operation: $operation,
                details: ['message' => "The response has no [{$payloadKey}] payload."],
            );
        }

        if (($payload['userErrors'] ?? []) !== []) {
            throw new ShopifyUserErrorException($operation, $payload['userErrors']);
        }

        return $payload;
    }

    /**
     * The operation's query followed by every fragment it uses, including nested ones.
     */
    public function document(string $operation): string
    {
        $parts = [$this->load($operation)];
        $pending = $this->spreads($parts[0]);
        $included = [];

        while ($pending !== []) {
            $fragment = array_shift($pending);

            if (isset($included[$fragment])) {
                continue;
            }

            $included[$fragment] = true;
            $parts[] = $source = $this->load("fragments/{$fragment}");
            $pending = [...$pending, ...$this->spreads($source)];
        }

        return implode("\n\n", $parts);
    }

    private function load(string $name): string
    {
        return $this->loaded[$name] ??= file_get_contents(resource_path("graphql/{$name}.graphql"))
            ?: throw new \InvalidArgumentException("GraphQL file [{$name}.graphql] not found or empty.");
    }

    /**
     * Named fragment spreads in a document; inline fragments ("... on Type") are skipped.
     *
     * @return list<string>
     */
    private function spreads(string $source): array
    {
        preg_match_all('/\.\.\.\s*([A-Z]\w*)/', $source, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(mixed $value): array
    {
        return match (true) {
            $value instanceof ResponseAccess => $value->toArray(),
            is_array($value) => $value,
            default => [],
        };
    }
}
