<?php

namespace App\Http\Controllers;

use App\Data\DashboardSummary;
use App\Exceptions\ShopifyApiException;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run(Auth::user(), 'dashboard/Summary');

            return view('dashboard.index', [
                'summary' => DashboardSummary::fromData($data),
                'error' => null,
            ]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('dashboard.index', [
                'summary' => null,
                'error' => "Couldn't load the dashboard from Shopify. Please try again.",
            ]);
        }
    }
}
