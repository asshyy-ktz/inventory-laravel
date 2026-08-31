<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Central authority for mutating on-hand stock.
 *
 * Every quantity change flows through here so that the WarehouseStock row and
 * the immutable StockMovement ledger stay in lock-step inside a transaction.
 */
class StockService
{
    /**
     * Record a stock movement, updating the warehouse stock row and ledger.
     *
     * @param  array{unit_cost?: float|null, batch?: \App\Models\Batch|null, reference?: \Illuminate\Database\Eloquent\Model|null, notes?: string|null, user_id?: int|null}  $opts
     */
    public function recordMovement(
        Product $product,
        Warehouse $warehouse,
        StockMovementType $type,
        float $quantity,
        array $opts = []
    ): StockMovement {
        if ($quantity <= 0) {
            throw new RuntimeException('Movement quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $warehouse, $type, $quantity, $opts): StockMovement {
            $stock = $this->lockStock($product, $warehouse);

            $inbound = $type->isInbound();
            $delta = $inbound ? $quantity : -$quantity;

            if (! $inbound && (float) $stock->available_quantity < $quantity) {
                throw new RuntimeException(sprintf(
                    'Insufficient available stock for product #%d in warehouse #%d: requested %s, available %s.',
                    $product->id,
                    $warehouse->id,
                    $quantity,
                    $stock->available_quantity
                ));
            }

            $stock->quantity = (float) $stock->quantity + $delta;
            $stock->save();

            /** @var Batch|null $batch */
            $batch = $opts['batch'] ?? null;

            if ($product->has_batches) {
                if ($inbound && $batch instanceof Batch) {
                    $batch->current_quantity = (float) $batch->current_quantity + $quantity;
                    if ($batch->status === BatchStatus::Depleted && (float) $batch->current_quantity > 0) {
                        $batch->status = BatchStatus::Active;
                    }
                    $batch->save();
                } elseif (! $inbound) {
                    $this->depleteBatchesFifo($product, $warehouse, $quantity);
                }
            }

            /** @var Model|null $reference */
            $reference = $opts['reference'] ?? null;

            $movement = new StockMovement([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'type' => $type,
                'quantity' => $delta,
                'unit_cost' => $opts['unit_cost'] ?? $product->cost_price,
                'batch_id' => $batch?->id,
                'notes' => $opts['notes'] ?? null,
                'user_id' => $opts['user_id'] ?? null,
            ]);

            if ($reference instanceof Model) {
                $movement->reference()->associate($reference);
            }

            $movement->save();

            $this->fireStockAdjusted($product, $warehouse, $stock, $delta);

            return $movement;
        });
    }

    /**
     * Apply a signed stock adjustment. A positive quantity increases on-hand
     * stock, a negative quantity decreases it — unlike recordMovement(), whose
     * direction is fixed by the movement type. Both cases are logged as an
     * Adjustment movement carrying the signed delta.
     *
     * @param  array{unit_cost?: float|null, batch?: \App\Models\Batch|null, reference?: \Illuminate\Database\Eloquent\Model|null, notes?: string|null, user_id?: int|null}  $opts
     */
    public function adjust(
        Product $product,
        Warehouse $warehouse,
        float $signedQuantity,
        array $opts = []
    ): StockMovement {
        if ($signedQuantity == 0.0) {
            throw new RuntimeException('Adjustment quantity must be non-zero.');
        }

        return DB::transaction(function () use ($product, $warehouse, $signedQuantity, $opts): StockMovement {
            $stock = $this->lockStock($product, $warehouse);
            $inbound = $signedQuantity > 0;
            $magnitude = abs($signedQuantity);

            if (! $inbound && (float) $stock->available_quantity < $magnitude) {
                throw new RuntimeException(sprintf(
                    'Insufficient available stock for product #%d in warehouse #%d: requested %s, available %s.',
                    $product->id,
                    $warehouse->id,
                    $magnitude,
                    $stock->available_quantity
                ));
            }

            $stock->quantity = (float) $stock->quantity + $signedQuantity;
            $stock->save();

            /** @var Batch|null $batch */
            $batch = $opts['batch'] ?? null;

            if ($product->has_batches) {
                if ($inbound && $batch instanceof Batch) {
                    $batch->current_quantity = (float) $batch->current_quantity + $magnitude;
                    if ($batch->status === BatchStatus::Depleted && (float) $batch->current_quantity > 0) {
                        $batch->status = BatchStatus::Active;
                    }
                    $batch->save();
                } elseif (! $inbound) {
                    $this->depleteBatchesFifo($product, $warehouse, $magnitude);
                }
            }

            /** @var Model|null $reference */
            $reference = $opts['reference'] ?? null;

            $movement = new StockMovement([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'type' => StockMovementType::Adjustment,
                'quantity' => $signedQuantity,
                'unit_cost' => $opts['unit_cost'] ?? $product->cost_price,
                'batch_id' => $batch?->id,
                'notes' => $opts['notes'] ?? null,
                'user_id' => $opts['user_id'] ?? null,
            ]);

            if ($reference instanceof Model) {
                $movement->reference()->associate($reference);
            }

            $movement->save();

            $this->fireStockAdjusted($product, $warehouse, $stock, $signedQuantity);

            return $movement;
        });
    }

    /**
     * Reserve stock, moving it out of the available pool without removing it.
     */
    public function reserve(Product $product, Warehouse $warehouse, float $quantity): WarehouseStock
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Reservation quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $warehouse, $quantity): WarehouseStock {
            $stock = $this->lockStock($product, $warehouse);

            if ((float) $stock->available_quantity < $quantity) {
                throw new RuntimeException('Cannot reserve more than the available quantity.');
            }

            $stock->reserved_quantity = (float) $stock->reserved_quantity + $quantity;
            $stock->save();

            $this->fireStockAdjusted($product, $warehouse, $stock, 0.0);

            return $stock;
        });
    }

    /**
     * Release a previously held reservation back into the available pool.
     */
    public function release(Product $product, Warehouse $warehouse, float $quantity): WarehouseStock
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Release quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $warehouse, $quantity): WarehouseStock {
            $stock = $this->lockStock($product, $warehouse);

            $stock->reserved_quantity = max(0, (float) $stock->reserved_quantity - $quantity);
            $stock->save();

            $this->fireStockAdjusted($product, $warehouse, $stock, 0.0);

            return $stock;
        });
    }

    /**
     * Fetch (or create) the warehouse stock row with a pessimistic lock.
     */
    protected function lockStock(Product $product, Warehouse $warehouse): WarehouseStock
    {
        $stock = WarehouseStock::query()
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->lockForUpdate()
            ->first();

        if ($stock === null) {
            $stock = new WarehouseStock([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'quantity' => 0,
                'reserved_quantity' => 0,
            ]);
            $stock->save();
        }

        return $stock;
    }

    /**
     * Deplete batches for an outbound movement, oldest-expiry first (FIFO),
     * then by creation order, decrementing each and marking depleted at zero.
     */
    protected function depleteBatchesFifo(Product $product, Warehouse $warehouse, float $quantity): void
    {
        $remaining = $quantity;

        $batches = Batch::query()
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('status', BatchStatus::Active)
            ->where('current_quantity', '>', 0)
            ->orderByRaw('expiry_date is null, expiry_date asc')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($remaining, (float) $batch->current_quantity);
            $batch->current_quantity = (float) $batch->current_quantity - $take;

            if ((float) $batch->current_quantity <= 0) {
                $batch->current_quantity = 0;
                $batch->status = BatchStatus::Depleted;
            }

            $batch->save();
            $remaining -= $take;
        }
    }

    /**
     * Dispatch the StockAdjusted event when it is available in the app.
     */
    protected function fireStockAdjusted(Product $product, Warehouse $warehouse, WarehouseStock $stock, float $delta): void
    {
        if (class_exists(\App\Events\StockAdjusted::class)) {
            event(new \App\Events\StockAdjusted($product, $warehouse, $stock, $delta));
        }
    }
}
