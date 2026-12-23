<?php

namespace App\Http\Requests;

use App\Enums\Inventory\AdjustmentReason;
use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryMoveRequest extends FormRequest
{
    use RedirectsWithSessionToken;

    /**
     * The verify.shopify middleware has already authenticated the session.
     * The "≤ available at from" check needs live stock, so the controller does it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'fromLocationId' => ['required', 'integer'],
            'toLocationId' => ['required', 'integer', 'different:fromLocationId'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'idempotencyKey' => ['required', 'uuid'],
        ];
    }

    /**
     * API 2027-01 has no inventoryMoveQuantities, so a move is one inventoryAdjustQuantities
     * call with two changes: −n available at "from", +n at "to". Shopify applies both or neither.
     *
     * @return array{name: string, reason: string, changes: list<array{delta: int, inventoryItemId: string, locationId: string}>}
     */
    public function toShopifyInput(string $inventoryItemId): array
    {
        $quantity = $this->integer('quantity');

        return [
            'name' => 'available',
            'reason' => $this->string('reason')->toString(),
            'changes' => [
                ['delta' => -$quantity, 'inventoryItemId' => $inventoryItemId, 'locationId' => Gid::make('Location', $this->integer('fromLocationId'))],
                ['delta' => $quantity, 'inventoryItemId' => $inventoryItemId, 'locationId' => Gid::make('Location', $this->integer('toLocationId'))],
            ],
        ];
    }
}
