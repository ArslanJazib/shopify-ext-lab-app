<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Database\Factories\QuoteRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * One quote request sent from the storefront. Holds personal data: never log its fields.
 */
#[Fillable(['shop_id', 'customer_id', 'name', 'email', 'product_id', 'variant_id', 'product_title', 'quantity', 'message', 'status', 'draft_order_id'])]
class QuoteRequest extends Model
{
    /** @use HasFactory<QuoteRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'product_id' => 'integer',
            'variant_id' => 'integer',
            'quantity' => 'integer',
            'draft_order_id' => 'integer',
            'status' => QuoteStatus::class,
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
     * Stored in lower case, so a GDPR request finds it however the customer typed it.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => Str::lower($value));
    }

    /**
     * Every query goes through this, so one shop never sees another's requests.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forShop(Builder $query, ShopModel $shop): void
    {
        $query->where('shop_id', $shop->getId()->toNative());
    }

    /**
     * Name, email or product title contains the term. The OR conditions are grouped,
     * because on their own they would escape the shop filter.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term): void {
            $query->whereLike('name', "%{$term}%")
                ->orWhereLike('email', "%{$term}%")
                ->orWhereLike('product_title', "%{$term}%");
        });
    }

    /**
     * Rows belonging to a customer, by ID or email, for the GDPR jobs.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCustomer(Builder $query, int $customerId, ?string $email): void
    {
        $query->where(function (Builder $query) use ($customerId, $email): void {
            $query->where('customer_id', $customerId);

            if (filled($email)) {
                $query->orWhere('email', Str::lower($email));
            }
        });
    }
}
