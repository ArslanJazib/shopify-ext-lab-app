<?php

namespace App\Http\Controllers;

use App\Enums\Exports\ExportStatus;
use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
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
     * status page. It only reads the database: the bulk_operations/finish webhook moves the
     * export forward, and "Check status" asks Shopify only if that webhook is late or lost.
     */
    public function show(): View
    {
        return view('exports.show', ['export' => $this->latestExport(), 'error' => null]);
    }

    /**
     * fallback "Check status" button, for when the bulk_operations/finish webhook
     * is late or lost. Uses the same step as the webhook job (Export::applyBulkOperation).
     */
    public function check(ShopifyGraphQL $shopify): RedirectResponse
    {
        $export = $this->latestExport();

        if ($export?->status !== ExportStatus::Running) {
            return $this->redirectWithToast('exports.products.show', [], 'Nothing to check');
        }

        try {
            $export->applyBulkOperation($shopify->run($this->shop(), 'bulk/Status', ['id' => $export->operation_id])['bulkOperation']);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return $this->backWithError("Couldn't check the export's progress. Please try again.");
        }

        return $this->redirectWithToast('exports.products.show', [], $export->status->label());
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
}
