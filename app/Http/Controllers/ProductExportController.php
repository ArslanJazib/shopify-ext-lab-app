<?php

namespace App\Http\Controllers;

use App\Enums\Exports\ExportStatus;
use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Jobs\BuildProductCsv;
use App\Models\Export;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductExportController extends Controller
{
    /**
     * start the bulk query and save an Export row to follow it.
     */
    public function store(ShopifyGraphQL $shopify): RedirectResponse
    {
        try {
            $payload = $shopify->mutate($this->shop(), 'bulk/ProductsExport', [], 'bulkOperationRunQuery');
        } catch (ShopifyUserErrorException $exception) {
            report($exception);

            // Only one bulk query can run per shop at a time.
            return $exception->hasCode('OPERATION_IN_PROGRESS')
                ? $this->redirectWithToast('exports.products.show', [], 'An export is already running')
                : $this->backWithError($exception->userErrors[0]['message'] ?? "Couldn't start the export.");
        } catch (ShopifyApiException $exception) {
            report($exception);

            return $this->backWithError("Couldn't start the export. Please try again.");
        }

        Export::create([
            'shop_id' => $this->shop()->getId()->toNative(),
            'operation_id' => $payload['bulkOperation']['id'],
            'status' => ExportStatus::Running,
        ]);

        return $this->redirectWithToast('exports.products.show', [], 'Export started');
    }

    /**
     * status page. While Shopify is still running the query, ask it for news;
     * once it's done, hand the file to the BuildProductCsv job.
     */
    public function show(ShopifyGraphQL $shopify): View
    {
        $export = $this->latestExport();
        $error = null;

        if ($export?->status === ExportStatus::Running) {
            try {
                $this->refresh($export, $shopify);
            } catch (ShopifyApiException $exception) {
                report($exception);
                $error = "Couldn't check the export's progress. It will retry on the next refresh.";
            }
        }

        return view('exports.show', ['export' => $export, 'error' => $error]);
    }

    /**
     * stream the finished CSV.
     */
    public function download(): StreamedResponse
    {
        $export = $this->latestExport();

        abort_unless($export?->status === ExportStatus::Ready && Storage::exists((string) $export->file_path), 404);

        return Storage::download($export->file_path, 'products-'.$export->created_at->format('Y-m-d').'.csv');
    }

    private function latestExport(): ?Export
    {
        return Export::query()
            ->where('shop_id', $this->shop()->getId()->toNative())
            ->latest('id')
            ->first();
    }

    /**
     * @throws ShopifyApiException
     */
    private function refresh(Export $export, ShopifyGraphQL $shopify): void
    {
        $operation = $shopify->run($this->shop(), 'bulk/Status', ['id' => $export->operation_id])['bulkOperation'];

        if ($operation === null) {
            $export->update(['status' => ExportStatus::Failed, 'error_code' => 'NOT_FOUND']);

            return;
        }

        $export->object_count = (int) $operation['objectCount'];

        if ($operation['status'] === 'COMPLETED') {
            $export->status = ExportStatus::Processing;
        } elseif (in_array($operation['status'], ['FAILED', 'CANCELED', 'EXPIRED'], true)) {
            $export->status = ExportStatus::Failed;
            $export->error_code = $operation['errorCode'] ?? $operation['status'];
        }

        $export->save();

        if ($export->status === ExportStatus::Processing) {
            // The url is null when the export matched nothing; the job then writes a header-only CSV.
            BuildProductCsv::dispatch($export->id, $operation['url']);
        }
    }
}
