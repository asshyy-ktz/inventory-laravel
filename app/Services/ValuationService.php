<?php

namespace App\Services;

use App\Enums\ValuationMethod;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Collection;

/**
 * Computes inventory valuation from the StockMovement ledger.
 *
 * Inbound movements are treated as cost lots; outbound movements consume those
 * lots according to the selected method. FIFO consumes the oldest lots first,
 * LIFO the newest, and weighted-average blends all inbound cost evenly.
 */
class ValuationService
{
    /**
     * FIFO value of on-hand stock for a product (optionally per-warehouse).
     */
    public function fifo(Product $product, ?Warehouse $warehouse = null): float
    {
        return $this->lotBasedValue($product, $warehouse, false);
    }

    /**
     * LIFO value of on-hand stock for a product (optionally per-warehouse).
     */
    public function lifo(Product $product, ?Warehouse $warehouse = null): float
    {
        return $this->lotBasedValue($product, $warehouse, true);
    }

    /**
     * Weighted-average value: (total inbound cost / total inbound qty) * on-hand.
     */
    public function weightedAverage(Product $product, ?Warehouse $warehouse = null): float
    {
        $movements = $this->movements($product, $warehouse);

        $inboundQty = 0.0;
        $inboundCost = 0.0;
        $onHand = 0.0;

        foreach ($movements as $movement) {
            $qty = (float) $movement->quantity;
            $onHand += $qty;

            if ($qty > 0) {
                $inboundQty += $qty;
                $inboundCost += $qty * (float) $movement->unit_cost;
            }
        }

        if ($inboundQty <= 0 || $onHand <= 0) {
            return 0.0;
        }

        $avgCost = $inboundCost / $inboundQty;

        return round(max(0.0, $onHand) * $avgCost, 2);
    }

    /**
     * Value a product using the given method.
     */
    public function valueFor(Product $product, ValuationMethod $method, ?Warehouse $warehouse = null): float
    {
        return match ($method) {
            ValuationMethod::Fifo => $this->fifo($product, $warehouse),
            ValuationMethod::Lifo => $this->lifo($product, $warehouse),
            ValuationMethod::WeightedAverage => $this->weightedAverage($product, $warehouse),
        };
    }

    /**
     * Valuation totals broken down by warehouse.
     *
     * @return array<int, array{warehouse_id: int, warehouse: string, value: float}>
     */
    public function reportByWarehouse(ValuationMethod $method): array
    {
        $report = [];

        Warehouse::query()->get()->each(function (Warehouse $warehouse) use ($method, &$report): void {
            $value = 0.0;
            Product::query()->get()->each(function (Product $product) use ($method, $warehouse, &$value): void {
                $value += $this->valueFor($product, $method, $warehouse);
            });

            $report[] = [
                'warehouse_id' => $warehouse->id,
                'warehouse' => $warehouse->name,
                'value' => round($value, 2),
            ];
        });

        return $report;
    }

    /**
     * Valuation totals broken down by product category.
     *
     * @return array<int, array{category_id: int|null, category: string, value: float}>
     */
    public function reportByCategory(ValuationMethod $method): array
    {
        $report = [];

        Product::query()
            ->with('category')
            ->get()
            ->groupBy('category_id')
            ->each(function (Collection $products, $categoryId) use ($method, &$report): void {
                $value = 0.0;
                foreach ($products as $product) {
                    $value += $this->valueFor($product, $method);
                }

                /** @var Category|null $category */
                $category = $products->first()->category;

                $report[] = [
                    'category_id' => $categoryId === '' ? null : $categoryId,
                    'category' => $category?->name ?? 'Uncategorized',
                    'value' => round($value, 2),
                ];
            });

        return array_values($report);
    }

    /**
     * Lot-based (FIFO/LIFO) valuation of the currently on-hand quantity.
     */
    protected function lotBasedValue(Product $product, ?Warehouse $warehouse, bool $newestFirst): float
    {
        $movements = $this->movements($product, $warehouse);

        /** @var array<int, array{qty: float, cost: float}> $lots */
        $lots = [];
        foreach ($movements as $movement) {
            if ((float) $movement->quantity > 0) {
                $lots[] = ['qty' => (float) $movement->quantity, 'cost' => (float) $movement->unit_cost];
            }
        }

        $onHand = 0.0;
        foreach ($movements as $movement) {
            $onHand += (float) $movement->quantity;
        }
        $onHand = max(0.0, $onHand);

        if ($onHand <= 0 || $lots === []) {
            return 0.0;
        }

        if ($newestFirst) {
            $lots = array_reverse($lots);
        }

        $remaining = $onHand;
        $value = 0.0;

        foreach ($lots as $lot) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, $lot['qty']);
            $value += $take * $lot['cost'];
            $remaining -= $take;
        }

        return round($value, 2);
    }

    /**
     * Fetch ledger movements for a product ordered oldest-first.
     *
     * @return \Illuminate\Support\Collection<int, StockMovement>
     */
    protected function movements(Product $product, ?Warehouse $warehouse): Collection
    {
        return StockMovement::query()
            ->where('product_id', $product->id)
            ->when($warehouse !== null, fn ($q) => $q->where('warehouse_id', $warehouse->id))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
