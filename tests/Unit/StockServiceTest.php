<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    private StockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Block any outbound translation HTTP calls triggered by model hooks
        Http::fake();

        // Safety: this test creates/drops tables — never run it against a real DB
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('StockServiceTest only runs on the sqlite test database.');
        }

        $this->createSchema();
        $this->service = app(StockService::class);
    }

    /**
     * Minimal schema for unit testing (full migrations contain MySQL-specific
     * statements that cannot run on the sqlite :memory: test database).
     */
    private function createSchema(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('products');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->default(0);
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->integer('initial_stock')->default(0);
            $table->integer('stock')->nullable();
            $table->string('type')->default('product');
            $table->string('image')->nullable();
            $table->json('images')->nullable();
            $table->timestamp('low_stock_notified_at')->nullable();
            $table->timestamps();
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

    public function test_increase_stock_records_movement(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $movement = $this->service->increase($product, 5, StockMovement::TYPE_PURCHASE_IN, [
            'unit_cost' => 60,
            'note' => 'Test purchase',
        ]);

        $this->assertSame(15, (int) $product->fresh()->stock);
        $this->assertSame(5, $movement->qty_change);
        $this->assertSame(15, $movement->balance_after);
        $this->assertSame(StockMovement::TYPE_PURCHASE_IN, $movement->movement_type);
        $this->assertSame(1, (int) $movement->shop_id);
        $this->assertSame('60.00', $movement->unit_cost);
    }

    public function test_decrease_stock_records_negative_qty(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $movement = $this->service->decrease($product, 4, StockMovement::TYPE_SALE_OUT, [
            'reference_type' => 'Invoice',
            'reference_id' => 99,
        ]);

        $this->assertSame(6, (int) $product->fresh()->stock);
        $this->assertSame(-4, $movement->qty_change);
        $this->assertSame(6, $movement->balance_after);
        $this->assertSame(StockMovement::TYPE_SALE_OUT, $movement->movement_type);
        $this->assertSame('Invoice', $movement->reference_type);
        $this->assertSame(99, (int) $movement->reference_id);
    }

    public function test_adjust_picks_direction_based_on_sign(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $in = $this->service->adjust($product, 3);
        $out = $this->service->adjust($product->fresh(), -2);

        $this->assertSame(StockMovement::TYPE_ADJUSTMENT_IN, $in->movement_type);
        $this->assertSame(StockMovement::TYPE_ADJUSTMENT_OUT, $out->movement_type);
        $this->assertSame(11, (int) $product->fresh()->stock);
    }

    public function test_insufficient_stock_is_blocked(): void
    {
        $product = $this->makeProduct(['stock' => 5]);

        try {
            $this->service->decrease($product, 10);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->errors()['stock'][0]);
        }

        $this->assertSame(5, (int) $product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_negative_stock_allowed_when_setting_enabled(): void
    {
        Setting::create(['shop_id' => 1, 'allow_negative_stock' => true]);
        $product = $this->makeProduct(['stock' => 3]);

        $movement = $this->service->decrease($product, 8);

        $this->assertSame(-5, (int) $product->fresh()->stock);
        $this->assertSame(-5, $movement->balance_after);
    }

    public function test_multiple_products_in_single_transaction(): void
    {
        $a = $this->makeProduct(['stock' => 20]);
        $b = $this->makeProduct(['stock' => 7]);

        DB::transaction(function () use ($a, $b) {
            $this->service->decrease($a, 5);
            $this->service->decrease($b, 3);
        });

        $this->assertSame(15, (int) $a->fresh()->stock);
        $this->assertSame(4, (int) $b->fresh()->stock);
        $this->assertSame(2, StockMovement::count());
    }

    public function test_failed_operation_rolls_back_stock_and_ledger(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        try {
            DB::transaction(function () use ($product) {
                $this->service->increase($product, 5);
                throw new \RuntimeException('simulated failure');
            });
        } catch (\RuntimeException $e) {
            // expected
        }

        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_tenant_isolation_via_shop_id(): void
    {
        $shopA = $this->makeProduct(['shop_id' => 1, 'stock' => 10]);
        $shopB = $this->makeProduct(['shop_id' => 2, 'stock' => 30]);

        $this->service->decrease($shopA, 4);

        $this->assertSame(6, (int) $shopA->fresh()->stock);
        $this->assertSame(30, (int) $shopB->fresh()->stock);

        $movement = StockMovement::latest('id')->first();
        $this->assertSame(1, (int) $movement->shop_id);
        $this->assertSame($shopA->id, $movement->product_id);
    }

    public function test_get_available_stock_reads_fresh_value(): void
    {
        $product = $this->makeProduct(['stock' => 8]);

        $this->assertSame(8, $this->service->getAvailableStock($product));

        $this->service->increase($product, 2);

        $this->assertSame(10, $this->service->getAvailableStock($product));
    }

    public function test_opening_stock_guard_and_record(): void
    {
        $product = $this->makeProduct(['stock' => 0]);

        // Second call must be blocked while stock is non-zero
        $this->service->recordOpeningStock($product, 50);
        $this->assertSame(50, (int) $product->fresh()->stock);

        $this->expectException(ValidationException::class);
        $this->service->recordOpeningStock($product->fresh(), 50);
    }

    public function test_invalid_type_and_zero_change_rejected(): void
    {
        $product = $this->makeProduct(['stock' => 5]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->record($product, 1, 'bogus_type');
    }

    public function test_zero_quantity_change_rejected(): void
    {
        $product = $this->makeProduct(['stock' => 5]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->record($product, 0, StockMovement::TYPE_ADJUSTMENT_IN);
    }
}
