<?php

namespace App\Http\Requests\Concerns;

use App\Helpers\EmbeddedUrl;

/**
 * Failed validation redirects back with the fresh session token, so the errors survive.
 */
trait RedirectsWithSessionToken
{
    protected function getRedirectUrl(): string
    {
        return EmbeddedUrl::previous();
    }
}
