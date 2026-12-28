<?php

namespace App\Http\Controllers;

use App\Data\Health\HealthReport;
use App\Enums\Webhooks\WebhookTopic;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Lead tooling: token, queue and webhook health for this shop, with warnings.
 */
class HealthController extends Controller
{
    public function __invoke(): View
    {
        return view('health.index', [
            'report' => HealthReport::forShop(Auth::user()),
            'topics' => WebhookTopic::options(),
        ]);
    }
}
