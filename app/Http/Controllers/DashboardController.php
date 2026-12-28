<?php

namespace App\Http\Controllers;

use App\Data\DashboardSummary;
use App\Exceptions\ShopifyApiException;
use App\Models\OrderActivity;
use App\Services\ShopifyGraphQL;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * "Today" is the shop's day, not the server's: the timezone is asked once a day and cached.
     * The two "today" counts let you compare the live API with what webhooks delivered.
     */
    public function __invoke(ShopifyGraphQL $shopify): View
    {
        try {
            $timezone = Cache::remember(
                "shops.{$this->shop()->getId()->toNative()}.timezone",
                now()->addDay(),
                fn (): string => $shopify->run(Auth::user(), 'shop/Timezone')['shop']['ianaTimezone'],
            );
            $startOfToday = CarbonImmutable::now($timezone)->startOfDay()->utc();

            $data = $shopify->run(Auth::user(), 'dashboard/Summary', [
                'ordersTodayQuery' => "created_at:>='{$startOfToday->format('Y-m-d\TH:i:s\Z')}'",
            ]);

            return view('dashboard.index', [
                'summary' => DashboardSummary::fromData($data),
                'ordersReceivedToday' => OrderActivity::receivedTodayCount($this->shop(), $timezone),
                'error' => null,
            ]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('dashboard.index', [
                'summary' => null,
                'ordersReceivedToday' => null,
                'error' => "Couldn't load the dashboard from Shopify. Please try again.",
            ]);
        }
    }
}
