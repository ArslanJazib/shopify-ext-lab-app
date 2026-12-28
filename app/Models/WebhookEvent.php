<?php

namespace App\Models;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Helpers\PiiMasker;
use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * One webhook delivery from Shopify: what arrived, and what the app did with it.
 *
 * The payload can hold personal data, so it is stored encrypted, never logged,
 * and masked before display. created_at is the received time.
 */
#[Fillable(['shop_id', 'topic', 'event_id', 'webhook_id', 'dedupe_key', 'triggered_at', 'payload', 'status', 'attempts', 'result', 'error', 'processed_at'])]
class WebhookEvent extends Model
{
    /** @use HasFactory<WebhookEventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WebhookStatus::class,
            'payload' => 'encrypted:array',
            'result' => 'array',
            'attempts' => 'integer',
            'triggered_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Includes uninstalled (soft-deleted) shops: shop/redact and late webhooks arrive after uninstall.
     *
     * @return BelongsTo<User, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shop_id')->withTrashed();
    }

    /**
     * Every query from a page goes through this, so one shop never sees another's events.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forShop(Builder $query, ShopModel $shop): void
    {
        $query->where('shop_id', $shop->getId()->toNative());
    }

    /**
     * The topic as an enum, or null for a topic the app no longer handles.
     * Kept as a plain string column so an unknown topic can't break loading the row.
     */
    public function topicCase(): ?WebhookTopic
    {
        return WebhookTopic::tryFrom($this->topic);
    }

    /**
     * The topic's label, or the raw topic for one the app no longer handles.
     */
    public function topicLabel(): string
    {
        return $this->topicCase()?->label() ?? $this->topic;
    }

    /**
     * The payload with emails, phone numbers, names and addresses masked, for the log screen.
     *
     * @return array<string, mixed>
     */
    public function maskedPayload(): array
    {
        return PiiMasker::mask($this->payload ?? []);
    }

    /**
     * Whether the payload is about this customer: their ID on a customer object
     * (or the payload itself for customers/* topics), or their email anywhere.
     */
    public function mentionsCustomer(int $customerId, ?string $email): bool
    {
        $payload = $this->payload ?? [];

        if (str_starts_with($this->topic, 'customers/') && (int) ($payload['id'] ?? 0) === $customerId) {
            return true;
        }

        return self::containsCustomer($payload, $customerId, $email === null ? null : strtolower($email));
    }

    /**
     * Put a failed event back in the queue's hands.
     */
    public function markQueued(): void
    {
        $this->update(['status' => WebhookStatus::Queued, 'error' => null]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function containsCustomer(array $data, int $customerId, ?string $email): bool
    {
        foreach ($data as $key => $value) {
            if ($key === 'customer' && is_array($value) && (int) ($value['id'] ?? 0) === $customerId) {
                return true;
            }

            if ($email !== null && is_string($value) && is_string($key) && str_contains(strtolower($key), 'email') && strtolower($value) === $email) {
                return true;
            }

            if (is_array($value) && self::containsCustomer($value, $customerId, $email)) {
                return true;
            }
        }

        return false;
    }
}
