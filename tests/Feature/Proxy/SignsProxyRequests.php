<?php

namespace Tests\Feature\Proxy;

/**
 * Builds App Proxy URLs signed the way Shopify signs them.
 */
trait SignsProxyRequests
{
    private const string SECRET = 'test-secret';

    /**
     * @param  array<string, string>  $extra
     */
    private function signedUrl(string $path, string $shop, array $extra = []): string
    {
        config(['shopify-app.api_secret' => self::SECRET]);

        $query = $extra + ['logged_in_customer_id' => '', 'path_prefix' => '/apps/ext-lab', 'shop' => $shop, 'timestamp' => '1700000000'];
        ksort($query);
        $message = implode('', array_map(fn (string $key): string => "{$key}={$query[$key]}", array_keys($query)));

        return "{$path}?".http_build_query($query + ['signature' => hash_hmac('sha256', $message, self::SECRET)]);
    }
}
