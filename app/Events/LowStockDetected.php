<?php

namespace App\Events;

use App\Models\Product;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a product's total stock is detected below its minimum level.
 */
class LowStockDetected
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  Product  $product          The product running low.
     * @param  float    $currentQuantity  Total on-hand quantity at detection time.
     */
    public function __construct(
        public readonly Product $product,
        public readonly float $currentQuantity,
    ) {
    }
}
