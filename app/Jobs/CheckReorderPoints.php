<?php

namespace App\Jobs;

use App\Events\LowStockDetected;
use App\Services\ReorderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Daily scan of every product sitting below its minimum stock level,
 * raising a LowStockDetected event for each so downstream listeners can
 * alert managers and suggest reorders.
 */
class CheckReorderPoints implements ShouldQueue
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
            Log::warning('CheckReorderPoints skipped: ReorderService unavailable.');

            return;
        }

        $count = 0;

        foreach ($service->productsBelowMinimum() as $product) {
            LowStockDetected::dispatch($product, $product->totalStock());
            $count++;
        }

        Log::info('CheckReorderPoints completed', ['products_below_minimum' => $count]);
    }
}
