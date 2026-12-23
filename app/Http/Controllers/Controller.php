<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Helpers\EmbeddedUrl;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Osiset\ShopifyApp\Contracts\ShopModel;

abstract class Controller
{
    /**
     * The shop that verify.shopify logged in for this request.
     */
    protected function shop(): ShopModel
    {
        return Auth::user();
    }

    /**
     * for write actions: run the Shopify write and turn its failures into responses.
     *
     * - userErrors → back to the form with the errors under its fields (and old input)
     * - request failures → back with an error banner
     *
     * @param  Closure(): RedirectResponse  $write
     * @param  array<string, string>  $fieldMap  Shopify field name => form field name
     */
    protected function attemptWrite(Closure $write, array $fieldMap = [], string $failureMessage = "Couldn't save the changes to Shopify. Please try again."): RedirectResponse
    {
        try {
            return $write();
        } catch (ShopifyUserErrorException $exception) {
            report($exception);

            throw $exception->toValidationException($fieldMap)->redirectTo(EmbeddedUrl::previous());
        } catch (ShopifyApiException $exception) {
            report($exception);

            return $this->backWithError($failureMessage);
        }
    }

    /**
     * Post/Redirect/Get to an app page, with a toast shown when it loads.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function redirectWithToast(string $route, array $parameters, string $toast): RedirectResponse
    {
        return redirect(EmbeddedUrl::route($route, $parameters))->with('toast', $toast);
    }

    protected function backWithToast(string $toast): RedirectResponse
    {
        return redirect(EmbeddedUrl::previous())->with('toast', $toast);
    }

    protected function backWithError(string $message): RedirectResponse
    {
        return redirect(EmbeddedUrl::previous())->withInput()->with('error', $message);
    }
}
