<?php

namespace App\Events;

use App\Models\PurchaseOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a purchase order is received (fully or partially) into stock.
 */
class PurchaseOrderReceived
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  PurchaseOrder  $purchaseOrder  The received purchase order.
     */
    public function __construct(
        public readonly PurchaseOrder $purchaseOrder,
    ) {
    }
}
