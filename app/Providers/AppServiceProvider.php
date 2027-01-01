<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        if (! $this->app->environment('testing')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('quote-requests', $this->quoteRequestLimits(...));
    }

    /**
     * 5 a minute per customer IP and shop, and 60 a minute for the whole shop. The second limit
     * still holds if someone fakes a different IP address for each request.
     *
     * @return list<Limit>
     */
    private function quoteRequestLimits(Request $request): array
    {
        $shop = (string) $request->query('shop');

        return [
            Limit::perMinute(5)->by("quote-customer:{$shop}|{$this->customerIp($request)}"),
            Limit::perMinute(60)->by("quote-shop:{$shop}"),
        ];
    }

    /**
     * Shopify sends the customer's address first in X-Forwarded-For. $request->ip() would give
     * the last untrusted hop, which here is Shopify's own server.
     */
    private function customerIp(Request $request): string
    {
        $forwarded = trim(explode(',', (string) $request->header('X-Forwarded-For'))[0]);

        return filter_var($forwarded, FILTER_VALIDATE_IP) ?: (string) $request->ip();
    }
}
