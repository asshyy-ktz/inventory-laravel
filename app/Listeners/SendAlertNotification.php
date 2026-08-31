<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Notifies the responsible warehouse manager(s) that a product is low on stock.
 *
 * Queued so alerting never blocks the request that triggered the detection.
 * The actual channel delivery is stubbed to the Log facade; swap in a
 * Notification when a channel is configured.
 */
class SendAlertNotification implements ShouldQueue
{
    /**
     * The name of the queue the job should be sent to.
     */
    public ?string $queue = 'notifications';

    /**
     * Handle the event.
     */
    public function handle(LowStockDetected $event): void
    {
        $product = $event->product;

        // Notification stub — replace with a Notifiable dispatch when ready:
        // Notification::send($managers, new LowStockAlert($product, $event->currentQuantity));
        Log::warning('Low stock alert', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'current_quantity' => $event->currentQuantity,
            'min_stock_level' => (float) $product->min_stock_level,
        ]);
    }
}
