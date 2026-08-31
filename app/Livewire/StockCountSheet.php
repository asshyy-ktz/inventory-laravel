<?php

namespace App\Livewire;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StockCountSheet extends Component
{
    public ?int $warehouse_id = null;

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public ?string $flash = null;

    public ?string $error = null;

    #[Computed]
    public function warehouses()
    {
        return Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function generate(): void
    {
        $this->flash = null;
        $this->error = null;
        $this->rows = [];

        if (! $this->warehouse_id) {
            $this->error = 'Select a warehouse first.';

            return;
        }

        $stocks = WarehouseStock::query()
            ->where('warehouse_id', $this->warehouse_id)
            ->with('product')
            ->get();

        foreach ($stocks as $stock) {
            if (! $stock->product) {
                continue;
            }

            $this->rows[] = [
                'product_id' => $stock->product_id,
                'product_name' => $stock->product->name,
                'sku' => $stock->product->sku,
                'expected' => (float) $stock->quantity,
                'actual' => (float) $stock->quantity,
            ];
        }

        if ($this->rows === []) {
            $this->error = 'No stock records found for this warehouse.';
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function variances(): array
    {
        return array_map(function (array $row): array {
            $row['variance'] = (float) ($row['actual'] ?? 0) - (float) ($row['expected'] ?? 0);

            return $row;
        }, $this->rows);
    }

    public function generateAdjustments(): void
    {
        $this->flash = null;
        $this->error = null;

        if (! $this->warehouse_id || $this->rows === []) {
            $this->error = 'Generate a count sheet first.';

            return;
        }

        $warehouse = Warehouse::findOrFail($this->warehouse_id);

        try {
            /** @var StockService $service */
            $service = app(StockService::class);
            $applied = 0;

            foreach ($this->rows as $row) {
                $variance = (float) ($row['actual'] ?? 0) - (float) ($row['expected'] ?? 0);

                if (abs($variance) < 0.0000001) {
                    continue;
                }

                $product = Product::find($row['product_id']);

                if (! $product) {
                    continue;
                }

                $service->adjust(
                    $product,
                    $warehouse,
                    $variance,
                    [
                        'notes' => sprintf(
                            '[Stock count · audit] Expected %s, counted %s (variance %s).',
                            $row['expected'],
                            $row['actual'],
                            $variance
                        ),
                        'user_id' => auth()->id(),
                    ]
                );

                $applied++;
            }

            $this->flash = $applied > 0
                ? "{$applied} adjustment(s) recorded from the count."
                : 'No variances to adjust.';

            $this->dispatch('stock-count-applied', warehouseId: $warehouse->id);
            $this->generate();
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.stock-count-sheet');
    }
}
