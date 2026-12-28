<?php

namespace App\Models;

use App\Enums\Exports\ExportStatus;
use App\Jobs\BuildProductCsv;
use Database\Factories\ExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * a bulk product export and its progress.
 */
#[Fillable(['shop_id', 'operation_id', 'status', 'error_code', 'object_count', 'file_path'])]
class Export extends Model
{
    /** @use HasFactory<ExportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ExportStatus::class,
            'object_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shop_id');
    }

    /**
     * Apply a bulk operation status from Shopify (the bulk/Status query). Once it has completed,
     * hand the file to BuildProductCsv. Used by the bulk_operations/finish webhook and the
     * "Check status" fallback, so both move an export forward the same way.
     *
     * @param  array{status: string, errorCode: ?string, objectCount: string|int|null, url: ?string}|null  $operation
     */
    public function applyBulkOperation(?array $operation): void
    {
        if ($operation === null) {
            $this->update(['status' => ExportStatus::Failed, 'error_code' => 'NOT_FOUND']);

            return;
        }

        $this->object_count = (int) $operation['objectCount'];

        if ($operation['status'] === 'COMPLETED') {
            $this->status = ExportStatus::Processing;
        } elseif (in_array($operation['status'], ['FAILED', 'CANCELED', 'EXPIRED'], true)) {
            $this->status = ExportStatus::Failed;
            $this->error_code = $operation['errorCode'] ?? $operation['status'];
        }

        // Both or neither: an export saved as Processing without its job would never finish.
        DB::transaction(function () use ($operation): void {
            $this->save();

            if ($this->status === ExportStatus::Processing) {
                // The url is null when the export matched nothing; the job then writes a header-only CSV.
                BuildProductCsv::dispatch($this->id, $operation['url']);
            }
        });
    }
}
