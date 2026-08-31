<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Events\StockAdjusted;

/**
 * After a stock adjustment, checks whether the affected product has fallen
 * below its minimum stock level and, if so, raises a LowStockDetected event.
 */
class CheckReorderPoint
{
    /**
     * Handle the event.
     */
    public function handle(StockAdjusted $event): void
    {
        $product = $event->movement->product;

        if ($product === null) {
            return;
        }

        if ($product->isBelowMinimum()) {
            LowStockDetected::dispatch($product, $product->totalStock());
        }
    }
}
