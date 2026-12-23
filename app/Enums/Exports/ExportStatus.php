<?php

namespace App\Enums\Exports;

/**
 * where an export is. Running = Shopify's bulk query; Processing = our CSV job.
 */
enum ExportStatus: string
{
    case Running = 'RUNNING';
    case Processing = 'PROCESSING';
    case Ready = 'READY';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Exporting from Shopify',
            self::Processing => 'Building CSV',
            self::Ready => 'Ready',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Ready => 'success',
            self::Failed => 'critical',
            default => 'info',
        };
    }

    public function isFinished(): bool
    {
        return $this === self::Ready || $this === self::Failed;
    }
}
