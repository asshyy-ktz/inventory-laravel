<?php

namespace App\Listeners;

use App\Events\StockAdjusted;
use Illuminate\Support\Facades\Log;

/**
 * Records an audit-trail entry for every stock adjustment.
 */
class LogAuditTrail
{
    /**
     * Handle the event.
     */
    public function handle(StockAdjusted $event): void
    {
        $movement = $event->movement;

        Log::info('Stock adjusted', [
            'movement_id' => $movement->id,
            'product_id' => $movement->product_id,
            'warehouse_id' => $movement->warehouse_id,
            'type' => $movement->type?->value,
            'quantity' => (float) $movement->quantity,
            'unit_cost' => (float) $movement->unit_cost,
            'batch_id' => $movement->batch_id,
            'user_id' => $movement->user_id,
            'reference_type' => $movement->reference_type,
            'reference_id' => $movement->reference_id,
        ]);
    }
}
