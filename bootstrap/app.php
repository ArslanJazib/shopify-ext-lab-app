<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Osiset\ShopifyApp\Http\Middleware\AuthProxy;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the Shopify CLI tunnel (and your load balancer in production)
        // so Laravel reads X-Forwarded-Proto/Host and builds https URLs.
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            '*',
        ]);

        // Check the App Proxy signature before counting the request against a rate limit.
        // Laravel would otherwise run the throttle first.
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: AuthProxy::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
