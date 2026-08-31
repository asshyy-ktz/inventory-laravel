<?php

namespace App\Jobs;

use App\Services\ReorderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Sends batched low-stock notifications, grouping low-stock products by the
 * responsible warehouse manager so each manager receives a single digest
 * rather than one alert per product.
 *
 * Delivery is stubbed to the Log facade; swap in a Notification when a channel
 * is configured.
 */
class SendLowStockAlerts implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = app(ReorderService::class);

        if ($service === null || ! method_exists($service, 'productsBelowMinimum')) {
            Log::warning('SendLowStockAlerts skipped: ReorderService unavailable.');

            return;
        }

        $products = collect($service->productsBelowMinimum());

        // Group each low-stock product by the manager of every warehouse that
        // currently holds a stock row for it.
        $byManager = [];

        foreach ($products as $product) {
            foreach ($product->warehouseStocks as $stock) {
                $manager = $stock->warehouse?->manager;
                $managerId = $manager?->id ?? 0;

                $byManager[$managerId]['manager_email'] = $manager?->email;
                $byManager[$managerId]['products'][] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'warehouse_id' => $stock->warehouse_id,
                    'on_hand' => (float) $stock->quantity,
                    'min_stock_level' => (float) $product->min_stock_level,
                ];
            }
        }

        foreach ($byManager as $managerId => $digest) {
            // Notification stub — replace with a Notifiable dispatch when ready.
            Log::warning('Low stock digest for manager', [
                'manager_id' => $managerId ?: null,
                'manager_email' => $digest['manager_email'] ?? null,
                'product_count' => count($digest['products'] ?? []),
                'products' => $digest['products'] ?? [],
            ]);
        }

        Log::info('SendLowStockAlerts completed', [
            'manager_groups' => count($byManager),
            'low_stock_products' => $products->count(),
        ]);
    }
}
