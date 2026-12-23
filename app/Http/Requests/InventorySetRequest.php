<?php

namespace App\Http\Requests;

use App\Enums\Inventory\AdjustmentReason;
use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventorySetRequest extends FormRequest
{
    use RedirectsWithSessionToken;

    /**
     * The verify.shopify middleware has already authenticated the session.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * currentQuantities holds the available quantity per location shown when the form rendered.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'locationId' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'idempotencyKey' => ['required', 'uuid'],
            'currentQuantities' => ['required', 'array'],
            'currentQuantities.*' => ['integer'],
        ];
    }

    /**
     * The quantity the merchant saw at the chosen location.
     */
    public function currentQuantity(): int
    {
        return (int) ($this->input('currentQuantities.'.$this->integer('locationId')) ?? 0);
    }

    /**
     * changeFromQuantity is a compare-and-set: Shopify refuses the change if the stock moved
     * since the page loaded, so a change made in the meantime isn't overwritten.
     *
     * @return array{name: string, reason: string, quantities: list<array<string, mixed>>}
     */
    public function toShopifyInput(string $inventoryItemId, int $currentQuantity): array
    {
        return [
            'name' => 'available',
            'reason' => $this->string('reason')->toString(),
            'quantities' => [[
                'inventoryItemId' => $inventoryItemId,
                'locationId' => Gid::make('Location', $this->integer('locationId')),
                'quantity' => $this->integer('quantity'),
                'changeFromQuantity' => $currentQuantity,
            ]],
        ];
    }
}
