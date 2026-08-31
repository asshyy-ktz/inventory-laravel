<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Services\ReorderService;
use Illuminate\Support\Facades\Log;

/**
 * Builds a reorder suggestion for a low-stock product using the ReorderService
 * and logs it for procurement follow-up.
 */
class SuggestReorder
{
    /**
     * Handle the event.
     */
    public function handle(LowStockDetected $event): void
    {
        $product = $event->product;
        $service = app(ReorderService::class);

        $suggestions = [];

        if ($service !== null && method_exists($service, 'suggestions')) {
            $all = $service->suggestions();

            // Narrow the full suggestion set down to this product when possible.
            $suggestions = collect($all)
                ->filter(function ($suggestion) use ($product) {
                    $productId = data_get($suggestion, 'product_id')
                        ?? data_get($suggestion, 'product.id');

                    return $productId === null || (int) $productId === (int) $product->id;
                })
                ->values()
                ->all();
        }

        Log::info('Reorder suggestion generated', [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'current_quantity' => $event->currentQuantity,
            'reorder_quantity' => (float) $product->reorder_quantity,
            'suggestions' => $suggestions,
        ]);
    }
}
