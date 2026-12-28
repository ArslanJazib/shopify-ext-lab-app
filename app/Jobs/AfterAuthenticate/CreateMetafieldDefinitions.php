<?php

namespace App\Jobs\AfterAuthenticate;

use App\Models\User;
use App\Services\ShopDefinitions;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Creates the metafield and metaobject definitions from Project 2 (swatch, size guide,
 * size guide link, registration field), replacing the Settings page buttons.
 *
 * Runs on every authentication, not only the first install, so it must be safe to repeat:
 * ShopDefinitions checks first and treats TAKEN as already done. ShouldBeUnique keeps a
 * burst of page loads from queueing the same setup many times.
 */
class CreateMetafieldDefinitions implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public function __construct(public User $shop) {}

    public function uniqueId(): string
    {
        return (string) $this->shop->id;
    }

    public function handle(ShopDefinitions $definitions): void
    {
        if ($this->shop->trashed() || ! $this->shop->hasOfflineAccess()) {
            return;
        }

        $definitions->ensureAll($this->shop);
    }
}
