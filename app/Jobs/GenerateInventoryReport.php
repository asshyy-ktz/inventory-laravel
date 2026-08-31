<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Asynchronously generates an inventory report and writes it to storage.
 *
 * This is a stub: it persists the requested parameters as a JSON artifact and
 * logs the resulting path. Replace the body with real report rendering (CSV,
 * XLSX, PDF) as needed.
 */
class GenerateInventoryReport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $parameters  Report filters/options.
     * @param  string                $disk        Filesystem disk to write to.
     */
    public function __construct(
        public readonly array $parameters = [],
        public readonly string $disk = 'local',
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $path = sprintf('reports/inventory-%s.json', Carbon::now()->format('Ymd-His'));

        $payload = [
            'generated_at' => Carbon::now()->toIso8601String(),
            'parameters' => $this->parameters,
            'rows' => [],
        ];

        Storage::disk($this->disk)->put(
            $path,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        Log::info('Inventory report generated', [
            'disk' => $this->disk,
            'path' => $path,
            'parameters' => $this->parameters,
        ]);
    }
}
