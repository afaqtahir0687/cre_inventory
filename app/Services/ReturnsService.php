<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles purchase returns, sales returns and manual stock adjustments.
 *
 * Financial design (documented):
 * - Purchase return reduces the supplier payable by its grand_total.
 *   refund_amount/refund_status track cash actually received back vs credit
 *   outstanding (grand_total - refund_amount). Historical supplier_payments
 *   are never modified.
 * - Sales return increases invoices.returned_amount; balance_due becomes
 *   max(0, grand_total - amount_paid - returned_amount). Invoice payments
 *   are never modified. Customer credit = returned value not yet refunded.
 * - Supplier::payable_balance subtracts active purchase returns.
 */
class ReturnsService
{
    public function __construct(private StockService $stock) {}

    // ---------------------------------------------------------------
    // Purchase returns
    // ---------------------------------------------------------------

    /**
     * Quantity of a purchase item already returned (active returns only).
     */
    public function purchaseItemReturnedQty(int $purchaseItemId): float
    {
        return (float) PurchaseReturnItem::where('purchase_item_id', $purchaseItemId)
            ->whereHas('purchaseReturn', fn ($q) => $q->where('status', PurchaseReturn::STATUS_ACTIVE))
            ->sum('quantity');
    }

    /**
     * Remaining returnable quantity for each item of a received purchase.
     */
    public function purchaseReturnableItems(Purchase $purchase): array
    {
        return $purchase->items->map(function (PurchaseItem $item) {
            $returned = $this->purchaseItemReturnedQty($item->id);
            return [
                'purchase_item_id' => $item->id,
                'product_id' => $item->product_id,
                'description' => $item->description,
                'received_qty' => (float) $item->quantity,
                'returned_qty' => $returned,
                'returnable_qty' => max(0, (float) $item->quantity - $returned),
                'unit_cost' => (float) $item->unit_cost,
            ];
        })->filter(fn ($i) => $i['returnable_qty'] > 0 && $i['product_id'])->values()->all();
    }

    public function createPurchaseReturn(array $data, array $items): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $items) {
            $purchase = Purchase::whereKey($data['purchase_id'])->lockForUpdate()->firstOrFail();

            if (!$purchase->isReceived()) {
                throw ValidationException::withMessages([
                    'purchase_id' => __('Only received purchases can be returned.'),
                ]);
            }

            // Re-validate returnable quantities under lock
            $validatedItems = $this->validatePurchaseReturnItems($purchase, $items);

            $grandTotal = round(array_sum(array_column($validatedItems, 'total')), 2);

            $return = PurchaseReturn::create([
                'shop_id' => $purchase->shop_id,
                'return_number' => \App\Helpers\SerialGenerator::generate('purchase_return', $data['return_date']),
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'return_date' => $data['return_date'],
                'status' => PurchaseReturn::STATUS_ACTIVE,
                'grand_total' => $grandTotal,
                'refund_amount' => 0,
                'refund_status' => 'credit',
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validatedItems as $item) {
                $return->items()->create($item);
                $this->applyPurchaseReturnStock($return, $item, -1);
            }

            return $return;
        });
    }

    private function validatePurchaseReturnItems(Purchase $purchase, array $items): array
    {
        $out = [];
        foreach ($items as $row) {
            $qty = (float) ($row['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $purchaseItem = $purchase->items->firstWhere('id', (int) ($row['purchase_item_id'] ?? 0));
            if (!$purchaseItem || !$purchaseItem->product_id) {
                throw ValidationException::withMessages([
                    'items' => __('Invalid purchase item selected.'),
                ]);
            }
            $returnable = (float) $purchaseItem->quantity - $this->purchaseItemReturnedQty($purchaseItem->id);
            if ($qty > $returnable + 0.0001) {
                throw ValidationException::withMessages([
                    'items' => __('Return quantity for "{:item}" exceeds the returnable quantity (:qty).', [
                        'item' => $purchaseItem->description, 'qty' => $returnable,
                    ]),
                ]);
            }
            $out[] = [
                'purchase_item_id' => $purchaseItem->id,
                'product_id' => $purchaseItem->product_id,
                'quantity' => $qty,
                'unit_cost' => (float) $purchaseItem->unit_cost,
                'total' => round($qty * (float) $purchaseItem->unit_cost, 2),
            ];
        }

        if (empty($out)) {
            throw ValidationException::withMessages([
                'items' => __('At least one item with quantity greater than zero is required.'),
            ]);
        }

        return $out;
    }

    private function applyPurchaseReturnStock(PurchaseReturn $return, array $item, int $direction): void
    {
        $product = Product::whereKey($item['product_id'])->lockForUpdate()->first();
        if (!$product) {
            return;
        }
        $qty = (float) $item['quantity'];
        if ($direction < 0) {
            $this->stock->decrease($product, $qty, StockMovement::TYPE_PURCHASE_RETURN_OUT, [
                'unit_cost' => $item['unit_cost'],
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $return->id,
                'note' => "Purchase Return #{$return->return_number}",
            ]);
        } else {
            $this->stock->increase($product, $qty, StockMovement::TYPE_ADJUSTMENT_IN, [
                'unit_cost' => $item['unit_cost'],
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $return->id,
                'note' => "Purchase Return #{$return->return_number} cancelled — stock restored",
            ]);
        }
    }

    /**
     * Cancel a purchase return: restores stock via adjustment_in.
     */
    public function cancelPurchaseReturn(PurchaseReturn $return): void
    {
        DB::transaction(function () use ($return) {
            $locked = PurchaseReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();
            if ($locked->isCancelled()) {
                return;
            }

            foreach ($locked->items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (!$product) {
                    continue;
                }
                $this->stock->increase($product, (float) $item->quantity, StockMovement::TYPE_ADJUSTMENT_IN, [
                    'unit_cost' => $item->unit_cost,
                    'reference_type' => PurchaseReturn::class,
                    'reference_id' => $locked->id,
                    'note' => "Purchase Return #{$locked->return_number} cancelled — stock restored",
                ]);
            }

            $locked->status = PurchaseReturn::STATUS_CANCELLED;
            $locked->save();
        });
    }

    // ---------------------------------------------------------------
    // Sales returns
    // ---------------------------------------------------------------

    public function invoiceItemReturnedQty(int $invoiceItemId): float
    {
        return (float) SalesReturnItem::where('invoice_item_id', $invoiceItemId)
            ->whereHas('salesReturn', fn ($q) => $q->where('status', SalesReturn::STATUS_ACTIVE))
            ->sum('quantity');
    }

    public function invoiceReturnableItems(Invoice $invoice): array
    {
        return $invoice->items
            ->filter(fn (InvoiceItem $i) => $i->product_id)
            ->map(function (InvoiceItem $item) {
                $returned = $this->invoiceItemReturnedQty($item->id);
                return [
                    'invoice_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'sold_qty' => (float) $item->quantity,
                    'returned_qty' => $returned,
                    'returnable_qty' => max(0, (float) $item->quantity - $returned),
                    'unit_price' => (float) $item->unit_price,
                ];
            })->filter(fn ($i) => $i['returnable_qty'] > 0)->values()->all();
    }

    public function createSalesReturn(array $data, array $items): SalesReturn
    {
        return DB::transaction(function () use ($data, $items) {
            $invoice = Invoice::whereKey($data['invoice_id'])->lockForUpdate()->firstOrFail();

            if (strtolower((string) $invoice->status) === 'cancelled') {
                throw ValidationException::withMessages([
                    'invoice_id' => __('Cancelled invoices cannot be returned.'),
                ]);
            }

            $validatedItems = $this->validateSalesReturnItems($invoice, $items);
            $grandTotal = round(array_sum(array_column($validatedItems, 'total')), 2);

            $return = SalesReturn::create([
                'shop_id' => $invoice->shop_id,
                'return_number' => \App\Helpers\SerialGenerator::generate('sales_return', $data['return_date']),
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'return_date' => $data['return_date'],
                'status' => SalesReturn::STATUS_ACTIVE,
                'grand_total' => $grandTotal,
                'refund_amount' => 0,
                'refund_status' => 'credit',
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validatedItems as $item) {
                $return->items()->create($item);
                if ($item['restock']) {
                    $product = Product::whereKey($item['product_id'])->lockForUpdate()->first();
                    if ($product) {
                        $this->stock->increase($product, (float) $item['quantity'], StockMovement::TYPE_SALES_RETURN_IN, [
                            'unit_cost' => $product->purchase_price,
                            'reference_type' => SalesReturn::class,
                            'reference_id' => $return->id,
                            'note' => "Sales Return #{$return->return_number}",
                        ]);
                    }
                }
            }

            // Reduce invoice balance by returned value — payments untouched.
            $invoice->returned_amount = (float) ($invoice->returned_amount ?? 0) + $grandTotal;
            $invoice->balance_due = max(0, (float) $invoice->grand_total - (float) $invoice->amount_paid - (float) $invoice->returned_amount);
            if ($invoice->balance_due <= 0.004) {
                $invoice->balance_due = 0;
                if (strtolower((string) $invoice->status) !== 'cancelled') {
                    $invoice->status = 'Paid';
                }
            } elseif ((float) $invoice->amount_paid > 0) {
                $invoice->status = 'Partially Paid';
            } else {
                $invoice->status = 'Unpaid';
            }
            $invoice->save();

            return $return;
        });
    }

    private function validateSalesReturnItems(Invoice $invoice, array $items): array
    {
        $out = [];
        foreach ($items as $row) {
            $qty = (float) ($row['quantity'] ?? 0);
            $restock = !empty($row['restock']);
            if ($qty <= 0) {
                continue;
            }
            $invoiceItem = $invoice->items->firstWhere('id', (int) ($row['invoice_item_id'] ?? 0));
            if (!$invoiceItem || !$invoiceItem->product_id) {
                throw ValidationException::withMessages([
                    'items' => __('Invalid invoice item selected.'),
                ]);
            }
            $returnable = (float) $invoiceItem->quantity - $this->invoiceItemReturnedQty($invoiceItem->id);
            if ($qty > $returnable + 0.0001) {
                throw ValidationException::withMessages([
                    'items' => __('Return quantity for "{:item}" exceeds the returnable quantity (:qty).', [
                        'item' => $invoiceItem->description, 'qty' => $returnable,
                    ]),
                ]);
            }
            $out[] = [
                'invoice_item_id' => $invoiceItem->id,
                'product_id' => $invoiceItem->product_id,
                'quantity' => $qty,
                'unit_price' => (float) $invoiceItem->unit_price,
                'total' => round($qty * (float) $invoiceItem->unit_price, 2),
                'restock' => $restock,
            ];
        }

        if (empty($out)) {
            throw ValidationException::withMessages([
                'items' => __('At least one item with quantity greater than zero is required.'),
            ]);
        }

        return $out;
    }

    /**
     * Cancel a sales return: reverses restocked stock, restores invoice balance.
     */
    public function cancelSalesReturn(SalesReturn $return): void
    {
        DB::transaction(function () use ($return) {
            $locked = SalesReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();
            if ($locked->isCancelled()) {
                return;
            }

            foreach ($locked->items as $item) {
                if (!$item->restock) {
                    continue;
                }
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (!$product) {
                    continue;
                }
                $this->stock->decrease($product, (float) $item->quantity, StockMovement::TYPE_ADJUSTMENT_OUT, [
                    'unit_cost' => $product->purchase_price,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $locked->id,
                    'note' => "Sales Return #{$locked->return_number} cancelled — stock reversed",
                ]);
            }

            $invoice = Invoice::whereKey($locked->invoice_id)->lockForUpdate()->first();
            if ($invoice) {
                $invoice->returned_amount = max(0, (float) ($invoice->returned_amount ?? 0) - (float) $locked->grand_total);
                $invoice->balance_due = max(0, (float) $invoice->grand_total - (float) $invoice->amount_paid - (float) $invoice->returned_amount);
                if ($invoice->balance_due > 0) {
                    $invoice->status = ((float) $invoice->amount_paid > 0) ? 'Partially Paid' : 'Unpaid';
                }
                $invoice->save();
            }

            $locked->status = SalesReturn::STATUS_CANCELLED;
            $locked->save();
        });
    }

    // ---------------------------------------------------------------
    // Stock adjustments
    // ---------------------------------------------------------------

    public function createAdjustment(array $data): StockAdjustment
    {
        return DB::transaction(function () use ($data) {
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();

            $before = (int) ($product->stock ?? 0);
            $qty = (float) $data['quantity'];
            $delta = $data['direction'] === 'in' ? $qty : -$qty;

            $movement = $this->stock->adjust($product->fresh(), $delta, [
                'note' => 'Manual adjustment (' . ($data['reason'] ?? 'other') . ')' . (isset($data['notes']) && $data['notes'] ? ': ' . $data['notes'] : ''),
                'reference_type' => StockAdjustment::class,
                'unit_cost' => $product->purchase_price,
            ]);

            $adjustment = StockAdjustment::create([
                'shop_id' => $product->shop_id,
                'product_id' => $product->id,
                'adjustment_date' => $data['adjustment_date'] ?? now()->toDateString(),
                'direction' => $data['direction'],
                'quantity' => $qty,
                'reason' => $data['reason'] ?? 'other',
                'notes' => $data['notes'] ?? null,
                'stock_before' => $before,
                'stock_after' => $movement->balance_after,
                'created_by' => auth()->id(),
            ]);

            // Link the ledger row to this adjustment record
            $movement->reference_id = $adjustment->id;
            $movement->save();

            return $adjustment;
        });
    }
}
