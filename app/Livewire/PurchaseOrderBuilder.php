<?php

namespace App\Livewire;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseOrderService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class PurchaseOrderBuilder extends Component
{
    public ?int $supplier_id = null;

    public ?int $warehouse_id = null;

    public float $tax_rate = 0.0;

    /** @var array<int, array{product_id: ?int, quantity: float, unit_cost: float}> */
    public array $lines = [];

    public ?string $flash = null;

    public ?string $error = null;

    public function mount(): void
    {
        $this->lines = [$this->emptyLine()];
    }

    /**
     * @return array{product_id: ?int, quantity: float, unit_cost: float}
     */
    protected function emptyLine(): array
    {
        return ['product_id' => null, 'quantity' => 1, 'unit_cost' => 0];
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'lines' => 'required|array|min:1',
            'lines.*.product_id' => 'required|integer|exists:products,id',
            'lines.*.quantity' => 'required|numeric|gt:0',
            'lines.*.unit_cost' => 'required|numeric|gte:0',
        ];
    }

    #[Computed]
    public function suppliers()
    {
        return Supplier::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function warehouses()
    {
        return Warehouse::query()->orderBy('name')->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function products()
    {
        return Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'cost_price']);
    }

    public function addLine(): void
    {
        $this->lines[] = $this->emptyLine();
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);

        if ($this->lines === []) {
            $this->lines = [$this->emptyLine()];
        }
    }

    /**
     * Prefill unit cost from the product when it is chosen.
     */
    public function updatedLines($value, $key): void
    {
        if (str_ends_with($key, '.product_id')) {
            [$index] = explode('.', $key);
            $product = $this->products->firstWhere('id', (int) $value);

            if ($product && (float) ($this->lines[(int) $index]['unit_cost'] ?? 0) === 0.0) {
                $this->lines[(int) $index]['unit_cost'] = (float) $product->cost_price;
            }
        }
    }

    #[Computed]
    public function subtotal(): float
    {
        return array_reduce($this->lines, function (float $carry, array $line): float {
            return $carry + ((float) ($line['quantity'] ?? 0) * (float) ($line['unit_cost'] ?? 0));
        }, 0.0);
    }

    #[Computed]
    public function taxAmount(): float
    {
        return round($this->subtotal() * ((float) $this->tax_rate / 100), 2);
    }

    #[Computed]
    public function total(): float
    {
        return round($this->subtotal() + $this->taxAmount(), 2);
    }

    public function submit(): void
    {
        $this->validate();
        $this->error = null;
        $this->flash = null;

        try {
            $payload = [
                'supplier_id' => $this->supplier_id,
                'warehouse_id' => $this->warehouse_id,
                'status' => PurchaseOrderStatus::Submitted,
                'order_date' => now()->toDateString(),
                'lines' => $this->lines,
                'tax_rate' => (float) $this->tax_rate / 100,
            ];

            if (class_exists(PurchaseOrderService::class)) {
                /** @var PurchaseOrderService $service */
                $service = app(PurchaseOrderService::class);

                if (method_exists($service, 'createOrder')) {
                    $order = $service->createOrder($payload);
                    $this->finish($order);

                    return;
                }
            }

            $this->finish($this->createOrderFallback());
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    protected function createOrderFallback(): PurchaseOrder
    {
        $order = PurchaseOrder::create([
            'po_number' => 'PO-'.now()->format('YmdHis'),
            'supplier_id' => $this->supplier_id,
            'warehouse_id' => $this->warehouse_id,
            'status' => PurchaseOrderStatus::Submitted,
            'order_date' => now()->toDateString(),
            'subtotal' => 0,
            'tax_amount' => 0,
            'total' => 0,
        ]);

        foreach ($this->lines as $line) {
            $order->items()->create([
                'product_id' => $line['product_id'],
                'quantity_ordered' => $line['quantity'],
                'quantity_received' => 0,
                'unit_cost' => $line['unit_cost'],
            ]);
        }

        $order->recalculateTotals((float) $this->tax_rate / 100);
        $order->save();

        return $order;
    }

    protected function finish(PurchaseOrder $order): void
    {
        $this->flash = "Purchase order {$order->po_number} submitted for approval.";
        $this->reset(['supplier_id', 'warehouse_id', 'tax_rate']);
        $this->lines = [$this->emptyLine()];
        $this->dispatch('purchase-order-created', orderId: $order->id);
    }

    public function render()
    {
        return view('livewire.purchase-order-builder');
    }
}
