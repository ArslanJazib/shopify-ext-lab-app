<?php

namespace App\Enums\Webhooks;

use App\Enums\Concerns\HasOptions;

/**
 * Where a received webhook is in its life.
 *
 * SkippedStale is an addition to the spec's list: it marks an orders/updated that arrived
 * after a newer one, so out-of-order delivery is visible in the webhook log.
 */
enum WebhookStatus: string
{
    use HasOptions;

    case Queued = 'queued';
    case Processed = 'processed';
    case Failed = 'failed';
    case SkippedDuplicate = 'skipped_duplicate';
    case SkippedStale = 'skipped_stale';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Processed => 'Processed',
            self::Failed => 'Failed',
            self::SkippedDuplicate => 'Skipped (duplicate)',
            self::SkippedStale => 'Skipped (out of date)',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Processed => 'success',
            self::Failed => 'critical',
            self::Queued => 'info',
            default => 'neutral',
        };
    }

    /**
     * Only failed events can be retried from the webhook log.
     */
    public function isRetryable(): bool
    {
        return $this === self::Failed;
    }
}
