<?php

namespace App\Jobs\Webhooks;

use App\Enums\Exports\ExportStatus;
use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\Export;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * bulk_operations/finish: find the export by operation ID. If it completed, fetch the
 * result URL and dispatch BuildProductCsv; if it failed, mark the export failed.
 * Replaces the polling in ProductExportController::show().
 */
class BulkOperationsFinishJob implements ShouldQueue
{
    use HandlesWebhookEvent;
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public int $webhookEventId) {}

    public function handle(ShopifyGraphQL $shopify): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $operationId = $this->webhookEvent()->payload['admin_graphql_api_id'] ?? null;
        $export = Export::query()
            ->where('shop_id', $this->webhookEvent()->shop_id)
            ->where('operation_id', $operationId)
            ->first();

        if ($export === null) {
            $this->markProcessed(['note' => 'Not an export this app started.']);

            return;
        }

        if ($export->status !== ExportStatus::Running) {
            $this->markProcessed(['note' => 'The export had already moved on (the status check got there first).']);

            return;
        }

        if (! $this->shopIsInstalled()) {
            $this->markProcessed(['note' => 'The shop has uninstalled; Shopify was not called.']);

            return;
        }

        // The webhook has no result URL, so ask for it; the same step the "Check status" button uses.
        $export->applyBulkOperation($shopify->run($this->shop(), 'bulk/Status', ['id' => $operationId])['bulkOperation']);

        $this->markProcessed(['export' => $export->id, 'exportStatus' => $export->status->value]);
    }
}
