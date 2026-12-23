<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Central service for purchase stock side-effects.
 *
 * Rules:
 * - Draft purchases never touch stock.
 * - Receiving a purchase increases stock once (guarded by status transition
 *   inside a locked transaction — double-submit safe).
 * - Editing a received purchase reverses old quantities then applies new ones.
 * - Cancelling a received purchase reverses its stock via adjustment_out
 *   movements (ledger rows are never deleted).
 * - All stock writes go through StockService (row locks + negative guard).
 */
class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * Apply purchase_in movements for every stocked item.
     * Caller must hold the purchase row lock / be inside a transaction.
     */
    public function applyStock(Purchase $purchase): void
    {
        foreach ($purchase->items as $item) {
            if (empty($item->product_id)) {
                continue;
            }
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }
            $qty = (float) $item->quantity;
            if ($qty <= 0) {
                continue;
            }
            $this->stock->increase($product, $qty, StockMovement::TYPE_PURCHASE_IN, [
                'unit_cost' => $item->unit_cost,
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'note' => "Purchase #{$purchase->purchase_number}",
            ]);
        }
    }

    /**
     * Reverse the stock impact of a received purchase using adjustment_out
     * movements (append-only ledger — nothing is deleted).
     */
    public function reverseStock(Purchase $purchase, string $reason): void
    {
        foreach ($purchase->items as $item) {
            if (empty($item->product_id)) {
                continue;
            }
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if (!$product) {
                continue;
            }
            $qty = (float) $item->quantity;
            if ($qty <= 0) {
                continue;
            }
            $this->stock->adjust($product, -$qty, [
                'note' => "{$reason} - Purchase #{$purchase->purchase_number}",
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'unit_cost' => $item->unit_cost,
            ]);
        }
    }

    /**
     * Transition draft -> received and apply stock exactly once.
     */
    public function receive(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Purchase::STATUS_RECEIVED) {
                return $locked; // already received — idempotent
            }
            if ($locked->status === Purchase::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => __('Cannot receive a cancelled purchase.'),
                ]);
            }

            $locked->status = Purchase::STATUS_RECEIVED;
            $locked->save();

            $this->applyStock($locked->fresh('items'));

            return $locked->fresh('items');
        });
    }

    /**
     * Cancel a purchase. Reverses stock if it was received.
     */
    public function cancel(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Purchase::STATUS_CANCELLED) {
                return $locked;
            }

            if ($locked->status === Purchase::STATUS_RECEIVED) {
                $this->reverseStock($locked->load('items'), 'Purchase cancelled — stock reversed');
            }

            $locked->status = Purchase::STATUS_CANCELLED;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Replace items/totals on a purchase. If the purchase is already
     * received, reverses the old stock then applies the new stock —
     * all inside one transaction.
     */
    public function syncItems(Purchase $purchase, array $items, array $totals): void
    {
        DB::transaction(function () use ($purchase, $items, $totals) {
            $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $wasReceived = $locked->status === Purchase::STATUS_RECEIVED;

            if ($wasReceived) {
                $this->reverseStock($locked->load('items'), 'Purchase edited — old stock reversed');
            }

            $locked->items()->delete();
            foreach ($items as $item) {
                $locked->items()->create($item);
            }

            $locked->fill($totals);
            $locked->save();

            if ($wasReceived) {
                $this->applyStock($locked->fresh('items'));
            }
        });
    }
}
