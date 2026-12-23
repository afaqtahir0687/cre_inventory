<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Centralized inventory stock engine.
 *
 * EVERY stock mutation in the system MUST go through this service so that
 * products.stock stays in sync with the append-only stock_movements ledger.
 */
class StockService
{
    /**
     * Increase stock (purchase receipt, sales return restock, opening stock, etc.).
     */
    public function increase(Product $product, int $quantity, string $movementType = StockMovement::TYPE_PURCHASE_IN, array $attributes = []): StockMovement
    {
        return $this->record($product, $quantity, $movementType, $attributes);
    }

    /**
     * Decrease stock (sale, purchase return, damage/write-off, etc.).
     */
    public function decrease(Product $product, int $quantity, string $movementType = StockMovement::TYPE_SALE_OUT, array $attributes = []): StockMovement
    {
        return $this->record($product, -$quantity, $movementType, $attributes);
    }

    /**
     * Manual stock adjustment. Sign of $quantityChange decides the movement type.
     */
    public function adjust(Product $product, int $quantityChange, array $attributes = []): StockMovement
    {
        $type = $quantityChange >= 0
            ? StockMovement::TYPE_ADJUSTMENT_IN
            : StockMovement::TYPE_ADJUSTMENT_OUT;

        return $this->record($product, $quantityChange, $type, $attributes);
    }

    /**
     * Core ledger writer. Runs in a transaction, locks the product row,
     * updates products.stock and appends a stock_movements record.
     *
     * @param  int  $qtyChange  Signed quantity (+ in / - out). Must not be 0.
     */
    public function record(Product $product, int $qtyChange, string $movementType, array $attributes = []): StockMovement
    {
        if (!in_array($movementType, StockMovement::TYPES, true)) {
            throw new \InvalidArgumentException("Invalid stock movement type: {$movementType}");
        }

        if ($qtyChange === 0) {
            throw new \InvalidArgumentException('Stock quantity change cannot be zero.');
        }

        return DB::transaction(function () use ($product, $qtyChange, $movementType, $attributes) {
            // Lock the product row so concurrent sales cannot oversell
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                throw (new \Illuminate\Database\Eloquent\ModelNotFoundException)->setModel(Product::class, [$product->getKey()]);
            }

            $current = (int) ($locked->stock ?? 0);
            $newStock = $current + $qtyChange;

            if ($newStock < 0 && !$this->negativeStockAllowed($locked)) {
                throw ValidationException::withMessages([
                    'stock' => "Insufficient stock for '{$locked->name}'. Available: {$current}, requested: " . abs($qtyChange) . ".",
                ]);
            }

            $locked->stock = $newStock;
            $locked->save();

            return StockMovement::create([
                'shop_id' => $locked->shop_id ?? current_shop_id(),
                'product_id' => $locked->id,
                'movement_type' => $movementType,
                'qty_change' => $qtyChange,
                'unit_cost' => $attributes['unit_cost'] ?? null,
                'balance_after' => $newStock,
                'reference_type' => $attributes['reference_type'] ?? null,
                'reference_id' => $attributes['reference_id'] ?? null,
                'note' => $attributes['note'] ?? null,
                'user_id' => $attributes['user_id'] ?? auth()->id(),
            ]);
        });
    }

    /**
     * Current sellable quantity for a product (fresh read from DB).
     */
    public function getAvailableStock(Product $product): int
    {
        $stock = Product::query()->whereKey($product->getKey())->value('stock');

        return (int) ($stock ?? $product->stock ?? 0);
    }

    /**
     * Record an opening-stock entry for a product.
     *
     * SAFETY: only allowed while the product's current stock is 0, unless
     * 'force' => true is passed explicitly. This prevents double counting
     * against existing stock values. Bulk initialization requires approval
     * and is intentionally NOT performed automatically.
     */
    public function recordOpeningStock(Product $product, ?int $quantity = null, array $attributes = []): StockMovement
    {
        $current = $this->getAvailableStock($product);

        if ($current !== 0 && empty($attributes['force'])) {
            throw ValidationException::withMessages([
                'stock' => "Opening stock can only be recorded for '{$product->name}' while current stock is 0 (current: {$current}). Use 'force' to override.",
            ]);
        }

        $qty = $quantity ?? max(0, (int) ($product->stock ?? 0));

        if ($qty <= 0) {
            throw new \InvalidArgumentException('Opening stock quantity must be greater than zero.');
        }

        return $this->record($product, $qty, StockMovement::TYPE_OPENING_STOCK, $attributes);
    }

    /**
     * Whether negative stock is permitted for this product's shop.
     * Controlled per-shop via settings.allow_negative_stock, with an
     * optional env-level override INVENTORY_ALLOW_NEGATIVE_STOCK=true.
     */
    protected function negativeStockAllowed(Product $product): bool
    {
        if (filter_var(env('INVENTORY_ALLOW_NEGATIVE_STOCK', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        try {
            $setting = null;
            if (!empty($product->shop_id)) {
                $setting = Setting::withoutGlobalScopes()->where('shop_id', $product->shop_id)->first();
            }
            $setting = $setting ?: current_setting();

            return (bool) ($setting->allow_negative_stock ?? false);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
