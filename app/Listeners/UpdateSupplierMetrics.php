<?php

namespace App\Listeners;

use App\Events\PurchaseOrderReceived;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Recomputes a supplier's rating based on the timeliness of the received
 * purchase order (expected vs. actual delivery date), using a simple
 * exponential moving-average heuristic bounded to the 1.0 - 5.0 range.
 */
class UpdateSupplierMetrics
{
    /**
     * Handle the event.
     */
    public function handle(PurchaseOrderReceived $event): void
    {
        $purchaseOrder = $event->purchaseOrder;
        $supplier = $purchaseOrder->supplier;

        if ($supplier === null) {
            return;
        }

        $expected = $purchaseOrder->expected_delivery_date;
        $received = $purchaseOrder->approved_at ?? Carbon::now();

        // Score this delivery: on-time or early = 5.0, degrading by ~0.5 per
        // late day, floored at 1.0.
        $deliveryScore = 5.0;

        if ($expected !== null) {
            $daysLate = Carbon::parse($expected)->startOfDay()
                ->diffInDays(Carbon::parse($received)->startOfDay(), false);

            if ($daysLate > 0) {
                $deliveryScore = max(1.0, 5.0 - ($daysLate * 0.5));
            }
        }

        // Blend into the existing rating (70% history, 30% latest delivery).
        $currentRating = (float) ($supplier->rating ?? $deliveryScore);
        $newRating = round(($currentRating * 0.7) + ($deliveryScore * 0.3), 2);

        $supplier->rating = max(1.0, min(5.0, $newRating));
        $supplier->save();

        Log::info('Supplier metrics updated', [
            'supplier_id' => $supplier->id,
            'purchase_order_id' => $purchaseOrder->id,
            'delivery_score' => $deliveryScore,
            'new_rating' => (float) $supplier->rating,
        ]);
    }
}
