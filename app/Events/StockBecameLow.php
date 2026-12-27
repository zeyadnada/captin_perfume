<?php

namespace App\Events;

use App\Models\ProductVariantStock;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StockBecameLow implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly string $locale;

    public readonly int $available;

    public function __construct(public readonly ProductVariantStock $stock)
    {
        $this->locale = app()->getLocale();
        $this->available = $stock->availableQuantity();
    }

    /**
     * Dispatch only when this write crossed the threshold, so a variant that
     * stays low does not alert staff again on every sale.
     */
    public static function dispatchIfCrossed(ProductVariantStock $stock, bool $wasLow): void
    {
        if (! $wasLow && $stock->isLowStock()) {
            self::dispatch($stock);
        }
    }
}
