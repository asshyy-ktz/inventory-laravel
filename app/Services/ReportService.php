<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only analytical reports over stock, movements and batches.
 */
class ReportService
{
    /**
     * Current stock levels per product across all warehouses.
     *
     * @return array<int, array<string, mixed>>
     */
    public function stockLevels(): array
    {
        return Product::query()
            ->with('warehouseStocks')
            ->get()
            ->map(function (Product $product): array {
                $onHand = $product->totalStock();

                return [
                    'product_id' => $product->id,
                    'product' => $product->name,
                    'sku' => $product->sku,
                    'on_hand' => $onHand,
                    'available' => $product->totalAvailable(),
                    'min_stock_level' => (float) $product->min_stock_level,
                    'max_stock_level' => (float) $product->max_stock_level,
                    'below_minimum' => $onHand <= (float) $product->min_stock_level,
                ];
            })
            ->all();
    }

    /**
     * Aggregate movement volume/value per type over a date range.
     *
     * @return array<string, array{count: int, quantity: float, value: float}>
     */
    public function movementAnalysis(Carbon $from, Carbon $to): array
    {
        $movements = StockMovement::query()
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $report = [];

        foreach (StockMovementType::cases() as $type) {
            $report[$type->value] = ['count' => 0, 'quantity' => 0.0, 'value' => 0.0];
        }

        foreach ($movements as $movement) {
            $key = $movement->type->value;
            $report[$key]['count']++;
            $report[$key]['quantity'] += abs((float) $movement->quantity);
            $report[$key]['value'] += abs($movement->totalCost());
        }

        foreach ($report as $key => $row) {
            $report[$key]['quantity'] = round($row['quantity'], 3);
            $report[$key]['value'] = round($row['value'], 2);
        }

        return $report;
    }

    /**
     * ABC classification by cumulative revenue contribution (A=80%, B=15%, C=5%).
     *
     * Revenue is approximated from outbound Sale movements valued at unit cost.
     *
     * @return array<int, array<string, mixed>>
     */
    public function abcAnalysis(): array
    {
        $revenueByProduct = StockMovement::query()
            ->where('type', StockMovementType::Sale->value)
            ->select('product_id', DB::raw('SUM(ABS(quantity) * unit_cost) as revenue'))
            ->groupBy('product_id')
            ->pluck('revenue', 'product_id');

        $total = (float) $revenueByProduct->sum();

        if ($total <= 0) {
            return [];
        }

        $sorted = $revenueByProduct
            ->map(fn ($revenue) => (float) $revenue)
            ->sortDesc();

        $products = Product::query()
            ->whereIn('id', $sorted->keys())
            ->get()
            ->keyBy('id');

        $cumulative = 0.0;
        $result = [];

        foreach ($sorted as $productId => $revenue) {
            $cumulative += $revenue;
            $cumulativePct = ($cumulative / $total) * 100;

            $class = match (true) {
                $cumulativePct <= 80 => 'A',
                $cumulativePct <= 95 => 'B',
                default => 'C',
            };

            $product = $products->get($productId);

            $result[] = [
                'product_id' => $productId,
                'product' => $product?->name,
                'sku' => $product?->sku,
                'revenue' => round($revenue, 2),
                'revenue_share' => round(($revenue / $total) * 100, 2),
                'cumulative_share' => round($cumulativePct, 2),
                'class' => $class,
            ];
        }

        return $result;
    }

    /**
     * Products with no stock movement in the last N days.
     *
     * @return array<int, array<string, mixed>>
     */
    public function deadStock(int $days = 90): array
    {
        $threshold = Carbon::now()->subDays($days);

        $recentlyMoved = StockMovement::query()
            ->where('created_at', '>=', $threshold)
            ->distinct()
            ->pluck('product_id');

        return Product::query()
            ->whereNotIn('id', $recentlyMoved)
            ->with('warehouseStocks')
            ->get()
            ->map(function (Product $product) use ($days): array {
                $lastMovement = StockMovement::query()
                    ->where('product_id', $product->id)
                    ->latest('created_at')
                    ->value('created_at');

                return [
                    'product_id' => $product->id,
                    'product' => $product->name,
                    'sku' => $product->sku,
                    'on_hand' => $product->totalStock(),
                    'last_movement_at' => $lastMovement,
                    'idle_days_threshold' => $days,
                ];
            })
            ->all();
    }

    /**
     * Active batches expiring within the next N days.
     *
     * @return array<int, array<string, mixed>>
     */
    public function expiringBatches(int $days = 30): array
    {
        $until = Carbon::now()->addDays($days);

        return Batch::query()
            ->where('status', BatchStatus::Active->value)
            ->whereNotNull('expiry_date')
            ->where('current_quantity', '>', 0)
            ->whereDate('expiry_date', '<=', $until)
            ->with('product')
            ->orderBy('expiry_date')
            ->get()
            ->map(fn (Batch $batch): array => [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'product_id' => $batch->product_id,
                'product' => $batch->product?->name,
                'current_quantity' => (float) $batch->current_quantity,
                'expiry_date' => $batch->expiry_date?->toDateString(),
                'days_to_expiry' => $batch->expiry_date
                    ? Carbon::now()->startOfDay()->diffInDays($batch->expiry_date, false)
                    : null,
            ])
            ->all();
    }
}
