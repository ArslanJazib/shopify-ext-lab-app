<?php

namespace App\Jobs;

use App\Enums\Exports\ExportStatus;
use App\Models\Export;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use SplFileObject;
use Throwable;

/**
 * turn a finished bulk export (JSONL on Shopify's storage) into a CSV for download.
 */
class BuildProductCsv implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    private const HEADER = ['product_id', 'title', 'handle', 'status', 'vendor', 'product_type', 'total_inventory', 'variant_id', 'sku', 'price'];

    public function __construct(public int $exportId, public ?string $url = null) {}

    /**
     * Download the JSONL to a temp file (not into memory), convert it, store the CSV.
     */
    public function handle(): void
    {
        $export = Export::findOrFail($this->exportId);
        $jsonlPath = tempnam(sys_get_temp_dir(), 'export-jsonl-');
        $csvPath = tempnam(sys_get_temp_dir(), 'export-csv-');

        try {
            if ($this->url === null) {
                file_put_contents($jsonlPath, '');
            } else {
                Http::timeout(120)->sink($jsonlPath)->get($this->url)->throw();
            }

            $this->convertJsonlToCsv($jsonlPath, $csvPath);

            $filePath = "exports/{$export->shop_id}/{$export->id}.csv";
            Storage::put($filePath, fopen($csvPath, 'r'));

            $export->update(['status' => ExportStatus::Ready, 'file_path' => $filePath]);
        } finally {
            @unlink($jsonlPath);
            @unlink($csvPath);
        }
    }

    /**
     * Mark the export FAILED once all tries are used up.
     */
    public function failed(?Throwable $exception): void
    {
        Export::whereKey($this->exportId)->update(['status' => ExportStatus::Failed, 'error_code' => 'CSV_BUILD_FAILED']);
    }

    /**
     * one JSON object per line. Variant lines are separate and point at their product
     * with "__parentId", so products are kept in a map and variants attached to them.
     * Output: one row per variant, product columns repeated (one row for a product without variants).
     */
    private function convertJsonlToCsv(string $jsonlPath, string $csvPath): void
    {
        $products = [];

        foreach (new SplFileObject($jsonlPath) as $line) {
            if (! is_string($line) || trim($line) === '') {
                continue;
            }

            $object = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

            if (isset($object['__parentId'])) {
                $products[$object['__parentId']]['variants'][] = $object;
            } else {
                $products[$object['id']] = ['product' => $object, 'variants' => $products[$object['id']]['variants'] ?? []];
            }
        }

        $csv = fopen($csvPath, 'w');
        fputcsv($csv, self::HEADER, escape: '');

        foreach ($products as $entry) {
            $product = $entry['product'] ?? null;

            if ($product === null) {
                continue;
            }

            $productColumns = [
                $product['id'],
                $product['title'] ?? '',
                $product['handle'] ?? '',
                $product['status'] ?? '',
                $product['vendor'] ?? '',
                $product['productType'] ?? '',
                $product['totalInventory'] ?? '',
            ];

            foreach ($entry['variants'] ?: [null] as $variant) {
                fputcsv($csv, [...$productColumns, $variant['id'] ?? '', $variant['sku'] ?? '', $variant['price'] ?? ''], escape: '');
            }
        }

        fclose($csv);
    }
}
