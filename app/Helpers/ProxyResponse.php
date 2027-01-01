<?php

namespace App\Helpers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * The two kinds of response an App Proxy request can get.
 */
class ProxyResponse
{
    /**
     * Content-Type: application/liquid, so Shopify renders it inside the theme's layout.
     */
    public static function liquid(View $view, int $status = 200): Response
    {
        return response($view->render(), $status, ['Content-Type' => 'application/liquid']);
    }

    /**
     * For the storefront form's fetch() call: {"message": "...", "errors": {field: [...]}}.
     *
     * @param  array<string, list<string>>  $errors
     */
    public static function json(string $message, array $errors = [], int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message] + ($errors === [] ? [] : ['errors' => $errors]), $status);
    }
}
