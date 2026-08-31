<?php

namespace App\Livewire;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ReceiveGoods extends Component
{
    public ?int $purchase_order_id = null;

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public ?string $flash = null;

    public ?string $error = null;

    #[Computed]
    public function pendingOrders()
    {
        return PurchaseOrder::query()
            ->whereIn('status', [
                PurchaseOrderStatus::Approved,
                PurchaseOrderStatus::PartiallyReceived,
            ])
            ->with('supplier')
            ->orderByDesc('order_date')
            ->get();
    }

    public function updatedPurchaseOrderId(): void
    {
        $this->loadItems();
    }

    public function loadItems(): void
    {
        $this->items = [];
        $this->flash = null;
        $this->error = null;

        if (! $this->purchase_order_id) {
            return;
        }

        $order = PurchaseOrder::with('items.product')->find($this->purchase_order_id);

        if (! $order) {
            return;
        }

        foreach ($order->items as $item) {
            $outstanding = $item->outstandingQuantity();

            $this->items[] = [
                'item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? 'Unknown',
                'sku' => $item->product?->sku,
                'has_batches' => (bool) ($item->product?->has_batches),
                'expected' => (float) $outstanding,
                'received' => (float) $outstanding,
                'discrepancy_note' => '',
                'batch_number' => '',
                'expiry_date' => '',
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'purchase_order_id' => 'required|integer|exists:purchase_orders,id',
            'items' => 'required|array|min:1',
            'items.*.received' => 'required|numeric|gte:0',
            'items.*.batch_number' => 'nullable|string|max:255',
            'items.*.expiry_date' => 'nullable|date',
            'items.*.discrepancy_note' => 'nullable|string|max:1000',
        ];
    }

    public function confirm(): void
    {
        $this->validate();
        $this->error = null;
        $this->flash = null;

        $order = PurchaseOrder::findOrFail($this->purchase_order_id);

        try {
            if (class_exists(PurchaseOrderService::class)) {
                /** @var PurchaseOrderService $service */
                $service = app(PurchaseOrderService::class);

                if (method_exists($service, 'receive')) {
                    $service->receive($order, $this->items);
                    $this->flash = "Goods received against {$order->po_number}.";
                    $this->dispatch('goods-received', orderId: $order->id);
                    $this->loadItems();

                    return;
                }
            }

            $this->error = 'PurchaseOrderService::receive is unavailable. No changes were applied.';
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.receive-goods');
    }
}
