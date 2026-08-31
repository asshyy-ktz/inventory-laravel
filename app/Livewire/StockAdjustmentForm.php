<?php

namespace App\Livewire;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StockAdjustmentForm extends Component
{
    public ?int $product_id = null;

    public ?int $warehouse_id = null;

    public ?float $quantity = null;

    public string $direction = 'increase';

    public ?string $reason = null;

    public ?string $notes = null;

    public ?string $flash = null;

    public ?string $error = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'product_id' => 'required|integer|exists:products,id',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'quantity' => 'required|numeric|gt:0',
            'direction' => 'required|in:increase,decrease',
            'reason' => 'required|string',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    #[Computed]
    public function products()
    {
        return Product::query()->orderBy('name')->get(['id', 'name', 'sku']);
    }

    #[Computed]
    public function warehouses()
    {
        return Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function currentStock(): float
    {
        if (! $this->product_id || ! $this->warehouse_id) {
            return 0.0;
        }

        $stock = WarehouseStock::query()
            ->where('product_id', $this->product_id)
            ->where('warehouse_id', $this->warehouse_id)
            ->first();

        return $stock ? (float) $stock->quantity : 0.0;
    }

    #[Computed]
    public function projectedStock(): float
    {
        $delta = ($this->direction === 'decrease' ? -1 : 1) * (float) ($this->quantity ?? 0);

        return $this->currentStock() + $delta;
    }

    public function preview(): void
    {
        $this->error = null;
        $this->validateOnly('quantity');
    }

    public function submit(): void
    {
        $this->validate();
        $this->error = null;
        $this->flash = null;

        $product = Product::findOrFail($this->product_id);
        $warehouse = Warehouse::findOrFail($this->warehouse_id);

        try {
            /** @var StockService $service */
            $service = app(StockService::class);

            $signed = abs((float) $this->quantity) * ($this->direction === 'decrease' ? -1 : 1);

            $service->adjust(
                $product,
                $warehouse,
                $signed,
                [
                    'notes' => trim(sprintf(
                        '[%s adjustment · %s] %s',
                        ucfirst($this->direction),
                        $this->reason,
                        (string) $this->notes
                    )),
                    'user_id' => auth()->id(),
                ]
            );

            $this->flash = 'Stock adjustment recorded.';
            $this->reset(['quantity', 'notes']);
            unset($this->currentStock);
            $this->dispatch('stock-adjusted', productId: $product->id);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.stock-adjustment-form', [
            'reasons' => AdjustmentReason::cases(),
        ]);
    }
}
