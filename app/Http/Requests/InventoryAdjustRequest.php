<?php

namespace App\Http\Requests;

use App\Enums\Inventory\AdjustmentReason;
use App\Helpers\Gid;
use App\Http\Requests\Concerns\RedirectsWithSessionToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryAdjustRequest extends FormRequest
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
     * idempotencyKey is a UUID generated when the form rendered, so a double submit sends the same key.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'locationId' => ['required', 'integer'],
            'delta' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'idempotencyKey' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array{name: string, reason: string, changes: list<array{delta: int, inventoryItemId: string, locationId: string}>}
     */
    public function toShopifyInput(string $inventoryItemId): array
    {
        return [
            'name' => 'available',
            'reason' => $this->string('reason')->toString(),
            'changes' => [[
                'delta' => $this->integer('delta'),
                'inventoryItemId' => $inventoryItemId,
                'locationId' => Gid::make('Location', $this->integer('locationId')),
            ]],
        ];
    }
}
