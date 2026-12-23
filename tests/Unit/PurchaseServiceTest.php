<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\PurchaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    private PurchaseService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();

        // Safety: this test creates/drops tables — never run it against a real DB
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('PurchaseServiceTest only runs on the sqlite test database.');
        }

        $this->createSchema();
        $this->service = app(PurchaseService::class);
    }

    private function createSchema(): void
    {
        foreach (['supplier_payments', 'purchase_items', 'purchases', 'purchase_returns', 'stock_movements', 'settings', 'suppliers', 'products'] as $t) {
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

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('status')->default('active');
            $table->decimal('grand_total', 15, 2)->default(0);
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

    private function makePurchase(Supplier $supplier, array $itemRows, string $status = 'draft'): Purchase
    {
        $purchase = Purchase::create([
            'shop_id' => 1,
            'purchase_number' => 'PO-' . uniqid(),
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'status' => $status,
            'grand_total' => 1000,
            'balance_due' => 1000,
            'payment_status' => 'unpaid',
        ]);

        foreach ($itemRows as $row) {
            PurchaseItem::create(array_merge(['purchase_id' => $purchase->id], $row));
        }

        return $purchase->fresh('items');
    }

    public function test_draft_purchase_does_not_change_stock(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makePurchase($supplier, [[
            'product_id' => $product->id,
            'description' => 'Item',
            'quantity' => 5,
            'unit_cost' => 50,
            'total' => 250,
        ]]);

        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_receive_increases_stock_once_and_is_idempotent(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makePurchase($supplier, [[
            'product_id' => $product->id,
            'description' => 'Item',
            'quantity' => 5,
            'unit_cost' => 50,
            'total' => 250,
        ]]);

        $this->service->receive($purchase);
        $this->assertSame(15, (int) $product->fresh()->stock);

        // Second receive call must NOT double-apply
        $this->service->receive($purchase->fresh());
        $this->assertSame(15, (int) $product->fresh()->stock);
        $this->assertSame(1, StockMovement::where('movement_type', 'purchase_in')->count());

        $movement = StockMovement::first();
        $this->assertSame(Purchase::class, $movement->reference_type);
        $this->assertSame('50.00', $movement->unit_cost);
    }

    public function test_sync_items_on_received_purchase_reverses_and_reapplies(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $p1 = $this->makeProduct(0);
        $p2 = $this->makeProduct(0);
        $purchase = $this->makePurchase($supplier, [[
            'product_id' => $p1->id, 'description' => 'A', 'quantity' => 10, 'unit_cost' => 50, 'total' => 500,
        ]]);
        $this->service->receive($purchase);
        $this->assertSame(10, (int) $p1->fresh()->stock);

        // Edit: replace item with different product/qty
        $this->service->syncItems($purchase->fresh(), [[
            'product_id' => $p2->id, 'description' => 'B', 'quantity' => 4, 'unit_cost' => 50,
            'discount' => 0, 'tax_percentage' => 0, 'total' => 200,
        ]], ['grand_total' => 200, 'balance_due' => 200]);

        $this->assertSame(0, (int) $p1->fresh()->stock);   // reversed
        $this->assertSame(4, (int) $p2->fresh()->stock);   // applied
        $this->assertSame(Purchase::STATUS_RECEIVED, $purchase->fresh()->status);
    }

    public function test_cancel_received_purchase_reverses_stock(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $product = $this->makeProduct(10);
        $purchase = $this->makePurchase($supplier, [[
            'product_id' => $product->id, 'description' => 'Item', 'quantity' => 5, 'unit_cost' => 50, 'total' => 250,
        ]]);
        $this->service->receive($purchase);
        $this->assertSame(15, (int) $product->fresh()->stock);

        $this->service->cancel($purchase->fresh());
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(Purchase::STATUS_CANCELLED, $purchase->fresh()->status);

        // Cancel is idempotent — no further stock change
        $this->service->cancel($purchase->fresh());
        $this->assertSame(10, (int) $product->fresh()->stock);
    }

    public function test_payment_recalculation_partial_and_full(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $purchase = $this->makePurchase($supplier, []);
        $purchase->update(['grand_total' => 1000, 'balance_due' => 1000]);

        SupplierPayment::create([
            'shop_id' => 1, 'supplier_id' => $supplier->id, 'purchase_id' => $purchase->id,
            'payment_date' => now()->toDateString(), 'amount' => 400, 'payment_method' => 'cash',
        ]);
        $purchase->recalculatePaymentStatus();
        $this->assertSame('partial', $purchase->fresh()->payment_status);
        $this->assertEquals(400, (float) $purchase->fresh()->amount_paid);
        $this->assertEquals(600, (float) $purchase->fresh()->balance_due);

        SupplierPayment::create([
            'shop_id' => 1, 'supplier_id' => $supplier->id, 'purchase_id' => $purchase->id,
            'payment_date' => now()->toDateString(), 'amount' => 600, 'payment_method' => 'bank',
        ]);
        $purchase->recalculatePaymentStatus();
        $this->assertSame('paid', $purchase->fresh()->payment_status);
        $this->assertEquals(0, (float) $purchase->fresh()->balance_due);
    }

    public function test_payment_delete_recalculates_balance(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1']);
        $purchase = $this->makePurchase($supplier, []);
        $purchase->update(['grand_total' => 1000, 'balance_due' => 1000]);

        $payment = SupplierPayment::create([
            'shop_id' => 1, 'supplier_id' => $supplier->id, 'purchase_id' => $purchase->id,
            'payment_date' => now()->toDateString(), 'amount' => 1000, 'payment_method' => 'cash',
        ]);
        $purchase->recalculatePaymentStatus();
        $this->assertSame('paid', $purchase->fresh()->payment_status);

        $payment->delete();
        $purchase->recalculatePaymentStatus();
        $this->assertSame('unpaid', $purchase->fresh()->payment_status);
        $this->assertEquals(1000, (float) $purchase->fresh()->balance_due);
    }

    public function test_supplier_payable_includes_opening_purchases_payments(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1', 'opening_balance' => 200]);
        $p = $this->makePurchase($supplier, []);
        $p->update(['status' => 'received', 'grand_total' => 800]);

        $this->assertEquals(1000, $supplier->fresh()->payable_balance);

        SupplierPayment::create([
            'shop_id' => 1, 'supplier_id' => $supplier->id, 'purchase_id' => $p->id,
            'payment_date' => now()->toDateString(), 'amount' => 300, 'payment_method' => 'cash',
        ]);
        $this->assertEquals(700, $supplier->fresh()->payable_balance);
    }

    public function test_cancelled_purchase_excluded_from_payable(): void
    {
        $supplier = Supplier::create(['shop_id' => 1, 'name' => 'S1', 'opening_balance' => 0]);
        $p = $this->makePurchase($supplier, []);
        $p->update(['status' => 'cancelled', 'grand_total' => 500]);

        $this->assertEquals(0, $supplier->fresh()->payable_balance);
    }

    public function test_purchase_tenant_isolation_columns(): void
    {
        $s1 = Supplier::create(['shop_id' => 1, 'name' => 'A']);
        $s2 = Supplier::create(['shop_id' => 2, 'name' => 'B']);
        $pa = $this->makePurchase($s1, []);
        $pb = Purchase::create([
            'shop_id' => 2, 'purchase_number' => 'PO-B', 'supplier_id' => $s2->id,
            'purchase_date' => now()->toDateString(), 'status' => 'draft',
        ]);

        $this->assertSame(1, (int) $pa->shop_id);
        $this->assertSame(2, (int) $pb->shop_id);
    }
}
