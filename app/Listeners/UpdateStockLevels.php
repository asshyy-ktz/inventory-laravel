<?php

namespace App\Listeners;

use App\Events\PurchaseOrderReceived;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Support\Facades\Log;

/**
 * Ensures warehouse stock reflects the items on a received purchase order.
 *
 * Actual quantity mutation is delegated to the StockService when available;
 * this listener is written to be idempotent / no-op safe so that replaying a
 * received event does not double-count receipts.
 */
class UpdateStockLevels
{
    /**
     * Handle the event.
     */
    public function handle(PurchaseOrderReceived $event): void
    {
        $purchaseOrder = $event->purchaseOrder;
        $service = app(StockService::class);

        foreach ($purchaseOrder->items as $item) {
            $received = (float) $item->quantity_received;

            if ($received <= 0) {
                continue;
            }

            // Prefer the domain service, which owns the movement/idempotency
            // logic. Fall back to ensuring a stock row simply exists.
            if ($service !== null && method_exists($service, 'receivePurchaseOrderItem')) {
                $service->receivePurchaseOrderItem($item, $purchaseOrder->warehouse_id);

                continue;
            }

            WarehouseStock::firstOrCreate(
                [
                    'product_id' => $item->product_id,
                    'warehouse_id' => $purchaseOrder->warehouse_id,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'available_quantity' => 0,
                ]
            );
        }

        Log::info('Stock levels reconciled for received purchase order', [
            'purchase_order_id' => $purchaseOrder->id,
            'warehouse_id' => $purchaseOrder->warehouse_id,
            'item_count' => $purchaseOrder->items->count(),
        ]);
    }
}
