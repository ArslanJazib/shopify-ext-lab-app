<?php

namespace App\Data\Health;

use App\Enums\Webhooks\WebhookTopic;
use App\Models\User;
use App\Models\WebhookEvent;
use Carbon\CarbonImmutable;
use Illuminate\Queue\Failed\CountableFailedJobProvider;
use Illuminate\Support\Facades\Queue;

/**
 * Everything the health page shows, gathered from the database only (no API call),
 * so the page still works when the token is the problem.
 */
final readonly class HealthReport
{
    /**
     * Expiring offline access tokens live one hour and are refreshed automatically, so the
     * warning watches the refresh token: once that expires the merchant has to open the app again.
     */
    private const int WARN_HOURS = 24;

    /**
     * @param  array<string, ?CarbonImmutable>  $lastWebhookByTopic  topic value => last received time
     */
    public function __construct(
        public string $tokenType,
        public ?CarbonImmutable $tokenExpiresAt,
        public ?CarbonImmutable $refreshTokenExpiresAt,
        public ?CarbonImmutable $lastTokenRefreshAt,
        public int $queueBacklog,
        public int $failedJobs,
        public array $lastWebhookByTopic,
    ) {}

    /**
     * The package sets password_updated_at every time it saves a token (install, token
     * exchange, refresh), so it is the last refresh. It is a DATE column, so the day only. Queue numbers are app-wide.
     */
    public static function forShop(User $shop): self
    {
        $date = fn (mixed $value): ?CarbonImmutable => $value === null ? null : CarbonImmutable::parse($value);
        $failer = app('queue.failer');

        $received = WebhookEvent::query()
            ->forShop($shop)
            ->selectRaw('topic, MAX(created_at) AS last_received')
            ->groupBy('topic')
            ->pluck('last_received', 'topic');

        return new self(
            tokenType: $shop->shopify_offline_access_token_expires_at !== null ? 'Expiring offline token' : 'Non-expiring offline token',
            tokenExpiresAt: $date($shop->shopify_offline_access_token_expires_at),
            refreshTokenExpiresAt: $date($shop->shopify_offline_refresh_token_expires_at),
            lastTokenRefreshAt: $date($shop->password_updated_at),
            queueBacklog: Queue::size(),
            failedJobs: $failer instanceof CountableFailedJobProvider ? $failer->count() : 0,
            lastWebhookByTopic: collect(WebhookTopic::cases())
                ->mapWithKeys(fn (WebhookTopic $topic): array => [$topic->value => $date($received[$topic->value] ?? null)])
                ->all(),
        );
    }

    /**
     * Banner messages: token expires within 24 hours, failed jobs exist.
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        $warnings = [];

        if ($this->refreshTokenExpiresAt?->isBefore(now()->addHours(self::WARN_HOURS))) {
            $warnings[] = "The shop's refresh token expires {$this->refreshTokenExpiresAt->diffForHumans()}. After that the app can't call Shopify until the merchant opens it again.";
        }

        if ($this->failedJobs > 0) {
            $warnings[] = "{$this->failedJobs} queued ".str('job')->plural($this->failedJobs).' failed. Check php artisan queue:failed.';
        }

        return $warnings;
    }
}
