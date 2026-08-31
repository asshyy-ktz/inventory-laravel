<?php

namespace App\Jobs;

use App\Enums\BatchStatus;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Daily processing of batches at or near expiry.
 *
 * Finds batches expiring within a window via the ReportService, marks any that
 * are already expired as BatchStatus::Expired, and logs the outcome so that
 * managers can be notified of soon-to-expire stock.
 */
class ProcessBatchExpiry implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  int  $days  Look-ahead window, in days, for expiring batches.
     */
    public function __construct(
        public readonly int $days = 30,
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = app(ReportService::class);

        if ($service === null || ! method_exists($service, 'expiringBatches')) {
            Log::warning('ProcessBatchExpiry skipped: ReportService unavailable.');

            return;
        }

        $batches = $service->expiringBatches($this->days);

        $expiredCount = 0;
        $expiringSoon = [];

        foreach ($batches as $batch) {
            if ($batch->isExpired() && $batch->status !== BatchStatus::Expired) {
                $batch->status = BatchStatus::Expired;
                $batch->save();
                $expiredCount++;

                continue;
            }

            $expiringSoon[] = [
                'batch_id' => $batch->id,
                'product_id' => $batch->product_id,
                'batch_number' => $batch->batch_number,
                'expiry_date' => optional($batch->expiry_date)->toDateString(),
            ];
        }

        Log::info('ProcessBatchExpiry completed', [
            'window_days' => $this->days,
            'expired_marked' => $expiredCount,
            'expiring_soon' => $expiringSoon,
        ]);
    }
}
