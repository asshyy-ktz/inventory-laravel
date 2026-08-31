<?php

namespace App\Livewire;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StockTransferForm extends Component
{
    public ?int $from_warehouse_id = null;

    public ?int $to_warehouse_id = null;

    public ?int $product_id = null;

    public ?float $quantity = null;

    public ?string $notes = null;

    public ?string $flash = null;

    public ?string $error = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'from_warehouse_id' => 'required|integer|exists:warehouses,id',
            'to_warehouse_id' => 'required|integer|different:from_warehouse_id|exists:warehouses,id',
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|numeric|gt:0|lte:'.max($this->availableQuantity(), 0),
            'notes' => 'nullable|string|max:1000',
        ];
    }

    #[Computed]
    public function warehouses()
    {
        return Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function products()
    {
        return Product::query()->orderBy('name')->get(['id', 'name', 'sku']);
    }

    #[Computed]
    public function availableQuantity(): float
    {
        if (! $this->product_id || ! $this->from_warehouse_id) {
            return 0.0;
        }

        $stock = WarehouseStock::query()
            ->where('product_id', $this->product_id)
            ->where('warehouse_id', $this->from_warehouse_id)
            ->first();

        return $stock ? (float) $stock->available_quantity : 0.0;
    }

    public function submit(): void
    {
        $this->validate();
        $this->error = null;
        $this->flash = null;

        $product = Product::findOrFail($this->product_id);
        $from = Warehouse::findOrFail($this->from_warehouse_id);
        $to = Warehouse::findOrFail($this->to_warehouse_id);
        $qty = (float) $this->quantity;

        try {
            /** @var StockService $service */
            $service = app(StockService::class);

            DB::transaction(function () use ($service, $product, $from, $to, $qty): StockTransfer {
                $service->recordMovement($product, $from, StockMovementType::TransferOut, $qty, [
                    'notes' => $this->notes,
                    'user_id' => auth()->id(),
                ]);

                $service->recordMovement($product, $to, StockMovementType::TransferIn, $qty, [
                    'notes' => $this->notes,
                    'user_id' => auth()->id(),
                ]);

                return StockTransfer::create([
                    'transfer_number' => 'TR-'.now()->format('YmdHis'),
                    'from_warehouse_id' => $from->id,
                    'to_warehouse_id' => $to->id,
                    'status' => StockTransferStatus::Received,
                    'transferred_by' => auth()->id(),
                    'received_by' => auth()->id(),
                    'items' => [[
                        'product_id' => $product->id,
                        'quantity' => $qty,
                    ]],
                    'notes' => $this->notes,
                ]);
            });

            $this->flash = 'Stock transfer completed.';
            $this->reset(['quantity', 'notes']);
            unset($this->availableQuantity);
            $this->dispatch('stock-transferred', productId: $product->id);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.stock-transfer-form');
    }
}
