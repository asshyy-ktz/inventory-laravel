<?php

namespace App\Events;

use App\Models\StockMovement;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever a product's stock level changes in a warehouse.
 *
 * The originating StockMovement carries the product, warehouse, type and
 * signed quantity, so listeners have full context for the adjustment.
 */
class StockAdjusted
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  StockMovement  $movement  The movement that caused the adjustment.
     */
    public function __construct(
        public readonly StockMovement $movement,
    ) {
    }
}
