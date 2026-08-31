<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use Illuminate\Database\Eloquent\Collection;

/**
 * Replenishment intelligence: which products are short, how much is already on
 * the way, and how much to order (including a classic EOQ helper).
 */
class ReorderService
{
    /**
     * Products whose total on-hand stock is at or below their minimum level.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    public function productsBelowMinimum(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->with(['warehouseStocks'])
            ->get()
            ->filter(fn (Product $product) => $product->totalStock() <= (float) $product->min_stock_level)
            ->values();
    }

    /**
     * Total outstanding (ordered minus received) quantity on open POs.
     */
    public function pendingIncomingQuantity(Product $product): float
    {
        return (float) PurchaseOrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('purchaseOrder', function ($query): void {
                $query->whereNotIn('status', [
                    PurchaseOrderStatus::Received->value,
                    PurchaseOrderStatus::Cancelled->value,
                ]);
            })
            ->get()
            ->sum(fn (PurchaseOrderItem $item) => $item->outstandingQuantity());
    }

    /**
     * Economic Order Quantity: sqrt(2 * D * S / H).
     *
     * @param  float  $annualDemand   Units demanded per year (D).
     * @param  float  $orderingCost   Fixed cost per order (S).
     * @param  float  $holdingCost    Annual holding cost per unit (H).
     */
    public function economicOrderQuantity(float $annualDemand, float $orderingCost, float $holdingCost): float
    {
        if ($annualDemand <= 0 || $orderingCost <= 0 || $holdingCost <= 0) {
            return 0.0;
        }

        return round(sqrt((2 * $annualDemand * $orderingCost) / $holdingCost), 3);
    }

    /**
     * Suggested replenishment per product, grouped by preferred supplier.
     *
     * The suggested quantity tops stock back up to the maximum (or covers the
     * shortfall below minimum using the configured reorder quantity), after
     * netting off quantities already inbound on open purchase orders.
     *
     * @return array<int|string, array{supplier_id: int|null, supplier: string, lines: array<int, array<string, mixed>>}>
     */
    public function suggestions(): array
    {
        $grouped = [];

        foreach ($this->productsBelowMinimum() as $product) {
            $onHand = $product->totalStock();
            $pending = $this->pendingIncomingQuantity($product);
            $projected = $onHand + $pending;

            $min = (float) $product->min_stock_level;
            $max = (float) $product->max_stock_level;
            $reorderQty = (float) $product->reorder_quantity;

            $target = $max > 0 ? $max : $min + $reorderQty;
            $needed = $target - $projected;

            if ($reorderQty > 0) {
                // Round up to whole multiples of the reorder quantity.
                $needed = ceil($needed / $reorderQty) * $reorderQty;
            }

            if ($needed <= 0) {
                continue;
            }

            $supplier = $this->preferredSupplier($product);
            $key = $supplier['id'] ?? 'unassigned';

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'supplier_id' => $supplier['id'],
                    'supplier' => $supplier['name'],
                    'lines' => [],
                ];
            }

            $grouped[$key]['lines'][] = [
                'product_id' => $product->id,
                'product' => $product->name,
                'sku' => $product->sku,
                'on_hand' => $onHand,
                'pending_incoming' => $pending,
                'min_stock_level' => $min,
                'reorder_quantity' => $reorderQty,
                'lead_time_days' => (int) $product->lead_time_days,
                'suggested_quantity' => $needed,
            ];
        }

        return $grouped;
    }

    /**
     * Resolve a product's preferred supplier from its most recent purchase order.
     *
     * @return array{id: int|null, name: string}
     */
    protected function preferredSupplier(Product $product): array
    {
        $item = PurchaseOrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('purchaseOrder')
            ->with('purchaseOrder.supplier')
            ->latest('id')
            ->first();

        $supplier = $item?->purchaseOrder?->supplier;

        return [
            'id' => $supplier?->id,
            'name' => $supplier?->name ?? 'Unassigned',
        ];
    }
}
