<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Orchestrates the purchase-order lifecycle: creation, submission, approval and
 * (partial) receipt into stock via the StockService.
 */
class PurchaseOrderService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    /**
     * Create a draft purchase order with its line items.
     *
     * @param  array<string, mixed>  $data   PO header attributes (supplier_id, warehouse_id, dates, notes...).
     * @param  array<int, array{product_id: int, quantity_ordered: float, unit_cost: float}>  $lines
     */
    public function createOrder(array $data, array $lines, float $taxRate = 0.0): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $lines, $taxRate): PurchaseOrder {
            $order = new PurchaseOrder(array_merge($data, [
                'po_number' => $data['po_number'] ?? $this->generatePoNumber(),
                'status' => PurchaseOrderStatus::Draft,
                'order_date' => $data['order_date'] ?? Carbon::now()->toDateString(),
            ]));
            $order->save();

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'quantity_ordered' => $line['quantity_ordered'],
                    'quantity_received' => $line['quantity_received'] ?? 0,
                    'unit_cost' => $line['unit_cost'],
                ]);
            }

            $order->load('items');
            $order->recalculateTotals($taxRate);
            $order->save();

            return $order;
        });
    }

    /**
     * Generate the next sequential PO number, e.g. "PO-000001".
     */
    public function generatePoNumber(): string
    {
        $last = PurchaseOrder::query()
            ->where('po_number', 'like', 'PO-%')
            ->orderByDesc('id')
            ->value('po_number');

        $next = 1;
        if ($last !== null && preg_match('/(\d+)$/', $last, $m) === 1) {
            $next = (int) $m[1] + 1;
        }

        return sprintf('PO-%06d', $next);
    }

    /**
     * Submit a draft order for approval.
     */
    public function submit(PurchaseOrder $order): PurchaseOrder
    {
        return $this->transitionTo($order, PurchaseOrderStatus::Submitted);
    }

    /**
     * Approve a submitted order. Requires an authorized user.
     */
    public function approve(PurchaseOrder $order, User $user): PurchaseOrder
    {
        if (! $user->hasRole(['admin', 'warehouse-manager'])) {
            throw new RuntimeException('User is not authorized to approve purchase orders.');
        }

        return DB::transaction(function () use ($order, $user): PurchaseOrder {
            $this->transitionTo($order, PurchaseOrderStatus::Approved, false);

            $order->approved_by = $user->id;
            $order->approved_at = Carbon::now();
            $order->save();

            return $order;
        });
    }

    /**
     * Apply a (partial) receipt: increment received quantities, push stock in
     * via a Purchase movement, and advance the PO status accordingly.
     *
     * @param  array<int, array{item_id?: int, product_id?: int, quantity: float, batch?: \App\Models\Batch|null, unit_cost?: float|null}>  $received
     */
    public function receive(PurchaseOrder $order, array $received, ?User $user = null): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $received, $user): PurchaseOrder {
            $current = $order->status;

            if (! in_array($current, [PurchaseOrderStatus::Approved, PurchaseOrderStatus::PartiallyReceived], true)) {
                throw new RuntimeException(sprintf(
                    'Purchase order in status "%s" cannot receive stock.',
                    $current->value
                ));
            }

            $order->loadMissing('items', 'warehouse');

            foreach ($received as $row) {
                $quantity = (float) $row['quantity'];
                if ($quantity <= 0) {
                    continue;
                }

                $item = $this->resolveItem($order, $row);
                $outstanding = $item->outstandingQuantity();

                if ($quantity > $outstanding) {
                    throw new RuntimeException(sprintf(
                        'Received quantity %s exceeds outstanding %s for item #%d.',
                        $quantity,
                        $outstanding,
                        $item->id
                    ));
                }

                $item->quantity_received = (float) $item->quantity_received + $quantity;
                $item->save();

                /** @var Product $product */
                $product = $item->product;

                $this->stockService->recordMovement(
                    $product,
                    $order->warehouse,
                    StockMovementType::Purchase,
                    $quantity,
                    [
                        'unit_cost' => $row['unit_cost'] ?? $item->unit_cost,
                        'batch' => $row['batch'] ?? null,
                        'reference' => $order,
                        'notes' => 'Purchase order receipt '.$order->po_number,
                        'user_id' => $user?->id,
                    ]
                );
            }

            $order->load('items');
            $target = $order->isFullyReceived()
                ? PurchaseOrderStatus::Received
                : PurchaseOrderStatus::PartiallyReceived;

            if ($order->status !== $target) {
                if (! $order->status->canTransitionTo($target)) {
                    throw new RuntimeException(sprintf(
                        'Cannot transition purchase order from "%s" to "%s".',
                        $order->status->value,
                        $target->value
                    ));
                }
                $order->status = $target;
                $order->save();
            }

            if (class_exists(\App\Events\PurchaseOrderReceived::class)) {
                event(new \App\Events\PurchaseOrderReceived($order));
            }

            return $order;
        });
    }

    /**
     * Resolve a receipt row to a concrete PO item.
     *
     * @param  array{item_id?: int, product_id?: int, quantity: float}  $row
     */
    protected function resolveItem(PurchaseOrder $order, array $row): PurchaseOrderItem
    {
        $item = null;

        if (isset($row['item_id'])) {
            $item = $order->items->firstWhere('id', $row['item_id']);
        } elseif (isset($row['product_id'])) {
            $item = $order->items->firstWhere('product_id', $row['product_id']);
        }

        if (! $item instanceof PurchaseOrderItem) {
            throw new RuntimeException('Receipt line does not match any purchase order item.');
        }

        return $item;
    }

    /**
     * Validate and apply a status transition, saving unless deferred.
     */
    protected function transitionTo(PurchaseOrder $order, PurchaseOrderStatus $target, bool $save = true): PurchaseOrder
    {
        if (! $order->status->canTransitionTo($target)) {
            throw new RuntimeException(sprintf(
                'Cannot transition purchase order from "%s" to "%s".',
                $order->status->value,
                $target->value
            ));
        }

        $order->status = $target;

        if ($save) {
            $order->save();
        }

        return $order;
    }
}
