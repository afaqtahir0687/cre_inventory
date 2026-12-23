<?php

namespace Tests\Unit;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ReturnsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnsServiceTest extends TestCase
{
    private ReturnsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();

        // Safety: this test creates/drops tables — never run it against a real DB
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('ReturnsServiceTest only runs on the sqlite test database.');
        }

        $this->createSchema();
        $this->service = app(ReturnsService::class);
    }

    private function createSchema(): void
    {
        foreach ([
            'sales_return_items', 'sales_returns', 'purchase_return_items', 'purchase_returns',
            'stock_adjustments', 'invoice_items', 'invoices', 'supplier_payments',
            'purchase_items', 'purchases', 'stock_movements', 'settings', 'suppliers', 'products',
        ] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->default(0);
            $table->integer('initial_stock')->default(0);
            $table->integer('stock')->nullable();
            $table->string('type')->default('product');
            $table->decimal('reorder_level', 15, 2)->nullable();
            $table->timestamp('low_stock_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('name');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('purchase_number');
            $table->unsignedBigInteger('supplier_id');
            $table->date('purchase_date');
            $table->string('status')->default('draft');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total_discount', 15, 2)->default(0);
            $table->decimal('total_tax', 15, 2)->default(0);
            $table->decimal('additional_charges', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->string('payment_status')->default('unpaid');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('description');
            $table->decimal('quantity', 15, 2);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_id')->nullable();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method')->default('cash');
            $table->string('reference_no')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('invoice_number');
            $table->date('invoice_date');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total_tax', 15, 2)->default(0);
            $table->decimal('total_discount', 15, 2)->default(0);
            $table->decimal('shipping', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->decimal('returned_amount', 15, 2)->default(0);
            $table->string('status')->default('Unpaid');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('description')->nullable();
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('quantity', 15, 2);
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('return_number');
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('supplier_id');
            $table->date('return_date');
            $table->string('status')->default('active');
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->string('refund_status')->default('credit');
            $table->string('refund_method')->nullable();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_return_id');
            $table->unsignedBigInteger('purchase_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->decimal('quantity', 15, 2);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('return_number');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('return_date');
            $table->string('status')->default('active');
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->string('refund_status')->default('credit');
            $table->string('refund_method')->nullable();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sales_return_id');
            $table->unsignedBigInteger('invoice_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->decimal('quantity', 15, 2);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->boolean('restock')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->date('adjustment_date');
            $table->string('direction');
            $table->decimal('quantity', 15, 2);
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->integer('stock_before')->default(0);
            $table->integer('stock_after')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->string('movement_type', 30);
            $table->integer('qty_change');
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->integer('balance_after')->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->boolean('allow_negative_stock')->default(false);
            $table->timestamps();
        });
    }

    private function makeProduct(int $stock = 0): Product
    {
        return Product::create([
            'shop_id' => 1,
            'name' => 'Prod ' . uniqid(),
            'sku' => 'P-' . uniqid(),
            'purchase_price' => 50,
            'sale_price' => 80,
            'initial_stock' => 0,
            'stock' => $stock,
            'type' => 'product',
        ]);
    }

    private function makeReceivedPurchase(Supplier $supplier, Product $product, float $qty, float $cost): Purchase
    {
        $purchase = Purchase::create([
            'shop_id' => 1,
            'purchase_number' => 'PO-' . uniqid(),
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'status' => Purchase::STATUS_RECEIVED,
            'grand_total' => $qty * $cost,
            'balance_due' => $qty * $cost,
            'payment_status' => 'unpaid',
        ]);
        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'description' => 'Item',
            'quantity' => $qty,
            'unit_cost' => $cost,
            'total' => $qty * $cost,
        ]);
        return $purchase->fresh('items');
    }

    private function makeInvoice(Product $product, float $qty, float $price): Invoice
    {
        $invoice = Invoice::create([
            'shop_id' => 1,
            'invoice_number' => 'INV-' . uniqid(),
            'invoice_date' => now()->toDateString(),
            'customer_id' => null,
            'grand_total' => $qty * $price,
            'amount_paid' => 0,
            'balance_due' => $qty * $price,
            'returned_amount' => 0,
            'status' => 'Unpaid',
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'description' => 'Item',
            'unit_price' => $price,
            'quantity' => $qty,
            'total' => $qty * $price,
        ]);
        return $invoice->fresh('items');
    }

    // ---------------- Purchase returns ----------------

    public function test_partial_purchase_return_decreases_stock_and_payable(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1', 'opening_balance' => 0]);
        $product = $this->makeProduct(15);
        $purchase = $this->makeReceivedPurchase($supplier, $product, 10, 50);
        $item = $purchase->items->first();

        $ret = $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString(), 'reason' => 'damaged'],
            [['purchase_item_id' => $item->id, 'quantity' => 4]]
        );

        $this->assertSame(11, (int) $product->fresh()->stock);
        $this->assertEquals(200, (float) $ret->grand_total);
        $this->assertEquals(300, $supplier->fresh()->payable_balance); // 500 - 200
        $this->assertSame(1, StockMovement::where('movement_type', 'purchase_return_out')->count());
        $this->assertSame(PurchaseReturn::class, StockMovement::first()->reference_type);
    }

    public function test_full_purchase_return_and_excess_rejected(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makeReceivedPurchase($supplier, $product, 5, 50);
        $item = $purchase->items->first();

        $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString()],
            [['purchase_item_id' => $item->id, 'quantity' => 5]]
        );
        $this->assertSame(5, (int) $product->fresh()->stock);

        // Excess return must throw
        $this->expectException(ValidationException::class);
        $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString()],
            [['purchase_item_id' => $item->id, 'quantity' => 1]]
        );
    }

    public function test_draft_purchase_cannot_be_returned(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(0);
        $purchase = Purchase::create([
            'shop_id' => 1, 'purchase_number' => 'PO-D', 'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(), 'status' => 'draft',
        ]);
        $pi = PurchaseItem::create([
            'purchase_id' => $purchase->id, 'product_id' => $product->id,
            'description' => 'X', 'quantity' => 5, 'unit_cost' => 50, 'total' => 250,
        ]);

        $this->expectException(ValidationException::class);
        $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString()],
            [['purchase_item_id' => $pi->id, 'quantity' => 1]]
        );
    }

    public function test_cancel_purchase_return_restores_stock(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makeReceivedPurchase($supplier, $product, 5, 50);
        $item = $purchase->items->first();

        $ret = $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString()],
            [['purchase_item_id' => $item->id, 'quantity' => 3]]
        );
        $this->assertSame(7, (int) $product->fresh()->stock);

        $this->service->cancelPurchaseReturn($ret->fresh());
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertEquals(250, $supplier->fresh()->payable_balance); // purchase grand_total restored after cancel

        // Idempotent
        $this->service->cancelPurchaseReturn($ret->fresh());
        $this->assertSame(10, (int) $product->fresh()->stock);
    }

    // ---------------- Sales returns ----------------

    public function test_partial_sales_return_restock_and_invoice_balance(): void
    {
        $product = $this->makeProduct(5);
        $invoice = $this->makeInvoice($product, 10, 80);
        $item = $invoice->items->first();

        $ret = $this->service->createSalesReturn(
            ['invoice_id' => $invoice->id, 'return_date' => now()->toDateString()],
            [['invoice_item_id' => $item->id, 'quantity' => 4, 'restock' => true]]
        );

        $this->assertSame(9, (int) $product->fresh()->stock); // 5 + 4 restocked
        $inv = $invoice->fresh();
        $this->assertEquals(320, (float) $inv->returned_amount);
        $this->assertEquals(480, (float) $inv->balance_due); // 800 - 0 - 320
        $this->assertSame('sales_return_in', StockMovement::latest('id')->first()->movement_type);
    }

    public function test_sales_return_without_restock_does_not_change_stock(): void
    {
        $product = $this->makeProduct(5);
        $invoice = $this->makeInvoice($product, 10, 80);
        $item = $invoice->items->first();

        $this->service->createSalesReturn(
            ['invoice_id' => $invoice->id, 'return_date' => now()->toDateString()],
            [['invoice_item_id' => $item->id, 'quantity' => 4, 'restock' => false]]
        );

        $this->assertSame(5, (int) $product->fresh()->stock);
        $this->assertEquals(320, (float) $invoice->fresh()->returned_amount);
    }

    public function test_sales_return_excess_and_foreign_item_rejected(): void
    {
        $product = $this->makeProduct(5);
        $invoice = $this->makeInvoice($product, 2, 80);
        $item = $invoice->items->first();
        $otherProduct = $this->makeProduct(0);
        $otherInvoice = $this->makeInvoice($otherProduct, 3, 80);
        $foreignItem = $otherInvoice->items->first();

        // Foreign invoice item must be rejected
        try {
            $this->service->createSalesReturn(
                ['invoice_id' => $invoice->id, 'return_date' => now()->toDateString()],
                [['invoice_item_id' => $foreignItem->id, 'quantity' => 1, 'restock' => true]]
            );
            $this->fail('Foreign item should have been rejected.');
        } catch (ValidationException $e) { /* expected */ }

        // Excess quantity must be rejected
        $this->expectException(ValidationException::class);
        $this->service->createSalesReturn(
            ['invoice_id' => $invoice->id, 'return_date' => now()->toDateString()],
            [['invoice_item_id' => $item->id, 'quantity' => 5, 'restock' => true]]
        );
    }

    public function test_cancel_sales_return_restores_invoice_and_stock(): void
    {
        $product = $this->makeProduct(5);
        $invoice = $this->makeInvoice($product, 10, 80);
        $item = $invoice->items->first();

        $ret = $this->service->createSalesReturn(
            ['invoice_id' => $invoice->id, 'return_date' => now()->toDateString()],
            [['invoice_item_id' => $item->id, 'quantity' => 4, 'restock' => true]]
        );
        $this->assertEquals(320, (float) $invoice->fresh()->returned_amount);

        $this->service->cancelSalesReturn($ret->fresh());
        $inv = $invoice->fresh();
        $this->assertEquals(0, (float) $inv->returned_amount);
        $this->assertEquals(800, (float) $inv->balance_due);
        $this->assertSame(5, (int) $product->fresh()->stock); // restock reversed
    }

    // ---------------- Stock adjustments ----------------

    public function test_adjustment_in_and_out_with_ledger(): void
    {
        $product = $this->makeProduct(10);

        $adjIn = $this->service->createAdjustment([
            'product_id' => $product->id, 'adjustment_date' => now()->toDateString(),
            'direction' => 'in', 'quantity' => 5, 'reason' => 'found', 'notes' => 'found in store',
        ]);
        $this->assertSame(15, (int) $product->fresh()->stock);
        $this->assertSame(10, $adjIn->stock_before);
        $this->assertSame(15, $adjIn->stock_after);

        $adjOut = $this->service->createAdjustment([
            'product_id' => $product->id, 'adjustment_date' => now()->toDateString(),
            'direction' => 'out', 'quantity' => 3, 'reason' => 'damaged',
        ]);
        $this->assertSame(12, (int) $product->fresh()->stock);
        $this->assertSame('adjustment_out', StockMovement::latest('id')->first()->movement_type);
        $this->assertSame(2, StockAdjustment::count());
    }

    public function test_adjustment_negative_stock_blocked(): void
    {
        $product = $this->makeProduct(2);

        $this->expectException(ValidationException::class);
        $this->service->createAdjustment([
            'product_id' => $product->id, 'adjustment_date' => now()->toDateString(),
            'direction' => 'out', 'quantity' => 5, 'reason' => 'lost',
        ]);
    }

    public function test_models_have_tenant_columns(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makeReceivedPurchase($supplier, $product, 5, 50);
        $item = $purchase->items->first();

        $ret = $this->service->createPurchaseReturn(
            ['purchase_id' => $purchase->id, 'return_date' => now()->toDateString()],
            [['purchase_item_id' => $item->id, 'quantity' => 1]]
        );
        $this->assertSame(1, (int) $ret->shop_id);

        $inv = $this->makeInvoice($product, 2, 80);
        $ii = $inv->items->first();
        $sret = $this->service->createSalesReturn(
            ['invoice_id' => $inv->id, 'return_date' => now()->toDateString()],
            [['invoice_item_id' => $ii->id, 'quantity' => 1, 'restock' => false]]
        );
        $this->assertSame(1, (int) $sret->shop_id);

        $adj = $this->service->createAdjustment([
            'product_id' => $product->id, 'adjustment_date' => now()->toDateString(),
            'direction' => 'in', 'quantity' => 1, 'reason' => 'other',
        ]);
        $this->assertSame(1, (int) $adj->shop_id);
    }
}
