<?php

namespace Tests\Unit;

use App\Http\Controllers\ProductController;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryMasterDataTest extends TestCase
{
    private StockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();

        // Safety: this test creates/drops tables — never run it against a real DB
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('InventoryMasterDataTest only runs on the sqlite test database.');
        }

        $this->createSchema();
        $this->service = app(StockService::class);
    }

    private function createSchema(): void
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('products');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->default(0);
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->integer('initial_stock')->default(0);
            $table->integer('stock')->nullable();
            $table->integer('reorder_level')->nullable();
            $table->string('type')->default('product');
            $table->string('image')->nullable();
            $table->json('images')->nullable();
            $table->timestamp('low_stock_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('tax_id')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Stub tables so Supplier::payable_balance aggregate queries work
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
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

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('status')->default('active');
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->boolean('allow_negative_stock')->default(false);
            $table->timestamps();
        });
    }

    private function makeProduct(array $attrs = []): Product
    {
        return Product::create(array_merge([
            'shop_id' => 1,
            'name' => 'Test Product ' . uniqid(),
            'sku' => 'TST-' . uniqid(),
            'price' => 100,
            'sale_price' => 100,
            'purchase_price' => 60,
            'tax_percentage' => 0,
            'initial_stock' => 0,
            'stock' => 0,
            'type' => 'product',
        ], $attrs));
    }

    public function test_brand_crud_and_product_count(): void
    {
        $brand = Brand::create(['shop_id' => 1, 'name' => 'Acme', 'status' => true]);
        $this->assertNotNull($brand->slug);

        $this->makeProduct(['brand_id' => $brand->id]);
        $this->makeProduct(['brand_id' => $brand->id]);

        $brand->loadCount('products');
        $this->assertSame(2, $brand->products_count);
    }

    public function test_supplier_opening_balance_is_payable(): void
    {
        $supplier = Supplier::create([
            'shop_id' => 1,
            'name' => 'Supplier One',
            'company_name' => 'SupCo',
            'opening_balance' => 500,
            'is_active' => true,
        ]);

        $this->assertSame(500.0, $supplier->payable_balance);
        $this->assertTrue($supplier->is_active);
    }

    public function test_product_accepts_brand_barcode_reorder(): void
    {
        $brand = Brand::create(['shop_id' => 1, 'name' => 'BrandX']);

        $product = $this->makeProduct([
            'brand_id' => $brand->id,
            'barcode' => '6291234567890',
            'reorder_level' => 5,
        ]);

        $fresh = $product->fresh(['brand']);
        $this->assertSame($brand->id, $fresh->brand_id);
        $this->assertSame('6291234567890', $fresh->barcode);
        $this->assertSame(5, $fresh->reorder_level);
        $this->assertSame('BrandX', $fresh->brand->name);
    }

    public function test_is_low_stock_respects_reorder_level(): void
    {
        $product = $this->makeProduct(['stock' => 10, 'initial_stock' => 100, 'reorder_level' => 12]);

        // 10% remaining would trigger legacy alert anyway — use reorder above stock
        $this->assertTrue($product->isLowStock());

        $product->update(['reorder_level' => 5]);
        // stock=10 > reorder=5, but initial_stock percentage (10%) still triggers legacy rule
        // so verify the explicit reorder branch directly via a product with high remaining %
        $product2 = $this->makeProduct(['stock' => 50, 'initial_stock' => 100, 'reorder_level' => 60]);
        $this->assertTrue($product2->isLowStock()); // 50% remaining but below reorder 60

        $product2->update(['reorder_level' => 40]);
        $this->assertFalse($product2->fresh()->isLowStock());
    }

    public function test_manual_adjustment_records_ledger_with_user_and_reason(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $movement = $this->service->adjust($product, 5, [
            'note' => 'Manual adjustment: stock count correction',
            'reference_type' => Product::class,
            'reference_id' => $product->id,
        ]);

        $this->assertSame(15, (int) $product->fresh()->stock);
        $this->assertSame(StockMovement::TYPE_ADJUSTMENT_IN, $movement->movement_type);
        $this->assertSame(15, $movement->balance_after);
        $this->assertSame($product->id, $movement->reference_id);
    }

    public function test_manual_decrease_blocked_when_insufficient(): void
    {
        $product = $this->makeProduct(['stock' => 3]);

        try {
            $this->service->adjust($product->fresh(), -5);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->errors()['stock'][0]);
        }

        $this->assertSame(3, (int) $product->fresh()->stock);
    }

    public function test_brand_and_supplier_tenant_isolation_columns(): void
    {
        $brandA = Brand::create(['shop_id' => 1, 'name' => 'BrandA']);
        $brandB = Brand::create(['shop_id' => 2, 'name' => 'BrandB']);
        $supA = Supplier::create(['shop_id' => 1, 'name' => 'SupA']);
        $supB = Supplier::create(['shop_id' => 2, 'name' => 'SupB']);

        $this->assertSame(1, (int) $brandA->shop_id);
        $this->assertSame(2, (int) $brandB->shop_id);
        $this->assertSame(1, (int) $supA->shop_id);
        $this->assertSame(2, (int) $supB->shop_id);
    }

    public function test_generate_unique_barcode_is_ean13(): void
    {
        $controller = new ProductController();
        $barcode = $controller->generateUniqueBarcode();

        $this->assertMatchesRegularExpression('/^\d{13}$/', $barcode);

        // Must be unique across calls
        $this->assertNotSame($barcode, $controller->generateUniqueBarcode());
    }
}
