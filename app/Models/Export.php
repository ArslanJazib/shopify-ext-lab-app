<?php

namespace App\Models;

use App\Enums\Exports\ExportStatus;
use Database\Factories\ExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
