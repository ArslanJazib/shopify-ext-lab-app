<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Request;

/**
 * URLs for redirects after a form post inside the Shopify admin iframe.
 *
 * A GET without a session token is bounced through /authenticate/token, and that extra
 * request uses up flashed data (toasts, validation errors) before the page shows it.
 * These URLs carry the token the form just sent (valid for about a minute), so the
 * redirect target loads in one request with the flash still there.
 */
class EmbeddedUrl
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $name, array $parameters = []): string
    {
        return route($name, $parameters + self::tokenParameters());
    }

    /**
     * The page the form was posted from, with the fresh token instead of the old one.
     */
    public static function previous(): string
    {
        $previous = url()->previous();
        $path = strtok($previous, '?');
        parse_str((string) parse_url($previous, PHP_URL_QUERY), $query);

        return $path.'?'.http_build_query(self::tokenParameters() + $query);
    }

    /**
     * @return array<string, string>
     */
    private static function tokenParameters(): array
    {
        return array_filter([
            'token' => Request::input('token'),
            'host' => Request::input('host'),
        ], fn (mixed $value): bool => is_string($value) && $value !== '');
    }
}
