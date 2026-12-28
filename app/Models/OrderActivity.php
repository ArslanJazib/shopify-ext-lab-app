<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OrderActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * A small record of each order, kept from orders/create and orders/updated webhooks.
 *
 * For activity and statistics only: no customer names, emails or addresses.
 * Order pages always load live from the API.
 */
#[Fillable(['shop_id', 'order_id', 'name', 'total_price', 'currency', 'financial_status', 'fulfillment_status', 'order_created_at', 'order_updated_at'])]
class OrderActivity extends Model
{
    /** @use HasFactory<OrderActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'total_price' => 'decimal:2',
            'order_created_at' => 'datetime',
            'order_updated_at' => 'datetime',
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forShop(Builder $query, ShopModel $shop): void
    {
        $query->where('shop_id', $shop->getId()->toNative());
    }

    /**
     * Create or update the row from an order webhook payload.
     *
     * Returns false, and changes nothing, when the payload's updated_at is older than
     * the stored order_updated_at (an out-of-order delivery). An equal time is applied
     * again, which changes nothing, so a repeated delivery is harmless.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function recordFromWebhook(ShopModel $shop, array $payload): bool
    {
        $updatedAt = CarbonImmutable::parse($payload['updated_at'])->utc();

        return DB::transaction(function () use ($shop, $payload, $updatedAt): bool {
            $stored = self::query()
                ->forShop($shop)
                ->where('order_id', $payload['id'])
                ->lockForUpdate()
                ->first();

            if ($stored !== null && $stored->order_updated_at->greaterThan($updatedAt)) {
                return false;
            }

            self::query()->updateOrCreate(
                ['shop_id' => $shop->getId()->toNative(), 'order_id' => $payload['id']],
                [
                    'name' => $payload['name'],
                    'total_price' => $payload['total_price'],
                    'currency' => $payload['currency'],
                    'financial_status' => $payload['financial_status'] ?? null,
                    'fulfillment_status' => $payload['fulfillment_status'] ?? null,
                    'order_created_at' => CarbonImmutable::parse($payload['created_at'])->utc(),
                    'order_updated_at' => $updatedAt,
                ],
            );

            return true;
        });
    }

    /**
     * Create or update the row from an orders/RecentlyUpdated node, for the catch-up job.
     * The node is mapped to the webhook's field names and status values, so both sources
     * store the same data and share the out-of-order check.
     *
     * @param  array<string, mixed>  $node
     */
    public static function recordFromApi(ShopModel $shop, array $node): bool
    {
        return self::recordFromWebhook($shop, [
            'id' => (int) $node['legacyResourceId'],
            'name' => $node['name'],
            'total_price' => $node['totalPriceSet']['shopMoney']['amount'],
            'currency' => $node['totalPriceSet']['shopMoney']['currencyCode'],
            'financial_status' => $node['displayFinancialStatus'] === null ? null : strtolower($node['displayFinancialStatus']),
            // Webhooks only know these three; anything else means nothing has shipped, which they send as null.
            'fulfillment_status' => match ($node['displayFulfillmentStatus']) {
                'FULFILLED' => 'fulfilled',
                'PARTIALLY_FULFILLED' => 'partial',
                'RESTOCKED' => 'restocked',
                default => null,
            },
            'created_at' => $node['createdAt'],
            'updated_at' => $node['updatedAt'],
        ]);
    }

    /**
     * Orders created today in the shop's timezone, for the dashboard card.
     */
    public static function receivedTodayCount(ShopModel $shop, string $timezone): int
    {
        $startOfToday = CarbonImmutable::now($timezone)->startOfDay();

        return self::query()
            ->forShop($shop)
            ->where('order_created_at', '>=', $startOfToday->utc())
            ->where('order_created_at', '<', $startOfToday->addDay()->utc())
            ->count();
    }
}
