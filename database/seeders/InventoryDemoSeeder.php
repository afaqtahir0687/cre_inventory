<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\PurchaseService;
use App\Services\ReturnsService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data for testing the Inventory module (Phases 2-5):
 * suppliers, brands, products, purchases (received), invoices with
 * payments, a couple of returns and stock adjustments.
 *
 * Run: php artisan db:seed --class=InventoryDemoSeeder
 * Safe to run only when no purchase data exists yet.
 */
class InventoryDemoSeeder extends Seeder
{
    private int $shopId;
    private StockService $stock;
    private PurchaseService $purchases;
    private ReturnsService $returns;

    public function run(): void
    {
        $shop = Shop::first();
        if (!$shop) {
            $this->command->error('No shop found. Run DatabaseSeeder first.');
            return;
        }
        $this->shopId = (int) $shop->id;
        $this->stock = app(StockService::class);
        $this->purchases = app(PurchaseService::class);
        $this->returns = app(ReturnsService::class);

        // Backfill shop_id for customers seeded before multi-tenancy
        Customer::withoutGlobalScopes()->whereNull('shop_id')->update(['shop_id' => $this->shopId]);

        DB::transaction(function () {
            $suppliers = $this->seedSuppliers();
            $brands = $this->seedBrands();
            $products = $this->seedProducts($brands);
            $this->seedPurchases($suppliers, $products);
            $this->seedInvoices($products);
            $this->seedReturnsAndAdjustments($suppliers, $products);
        });

        $this->command->info('Inventory demo data seeded.');
    }

    private function seedSuppliers(): array
    {
        $data = [
            ['name' => 'Metro Traders', 'company_name' => 'Metro Traders (Pvt) Ltd', 'phone' => '+92-42-35710001', 'whatsapp' => '+92-300-9000001', 'email' => 'sales@metrotraders.pk', 'address' => 'Industrial Area, Sundar Road', 'city' => 'Lahore', 'country' => 'Pakistan', 'tax_id' => 'NTN-1000001', 'opening_balance' => 5000],
            ['name' => 'City Distributors', 'company_name' => 'City Distributors', 'phone' => '+92-21-34550002', 'whatsapp' => '+92-333-9000002', 'email' => 'orders@citydist.pk', 'address' => 'Garden East', 'city' => 'Karachi', 'country' => 'Pakistan', 'tax_id' => 'NTN-1000002', 'opening_balance' => 0],
            ['name' => 'Punjab Wholesale', 'company_name' => 'Punjab Wholesale Co.', 'phone' => '+92-51-44330003', 'whatsapp' => '+92-321-9000003', 'email' => 'info@punjabwholesale.pk', 'address' => 'Industrial Estate', 'city' => 'Faisalabad', 'country' => 'Pakistan', 'tax_id' => 'NTN-1000003', 'opening_balance' => 12000],
            ['name' => 'National Imports', 'company_name' => 'National Imports (Pvt) Ltd', 'phone' => '+92-51-9200004', 'whatsapp' => '+92-345-9000004', 'email' => 'import@national.pk', 'address' => 'MC Industrial Area', 'city' => 'Faisalabad', 'country' => 'Pakistan', 'tax_id' => 'NTN-1000004', 'opening_balance' => 0],
        ];

        $out = [];
        foreach ($data as $row) {
            $out[] = Supplier::firstOrCreate(
                ['shop_id' => $this->shopId, 'name' => $row['name']],
                $row + ['is_active' => true]
            );
        }
        return $out;
    }

    private function seedBrands(): array
    {
        $names = ['Acme', 'PrimeLine', 'ValueMax'];
        $out = [];
        foreach ($names as $name) {
            $out[] = Brand::firstOrCreate(
                ['shop_id' => $this->shopId, 'name' => $name],
                ['slug' => strtolower($name), 'status' => true]
            );
        }
        return $out;
    }

    private function seedProducts(array $brands): array
    {
        $categories = Category::where('shop_id', $this->shopId)->get();
        $units = Unit::where('shop_id', $this->shopId)->get();
        $cat = fn () => $categories->isNotEmpty() ? $categories->random()->id : null;
        $unit = fn () => $units->isNotEmpty() ? $units->random()->id : null;

        $items = [
            ['name' => 'Wireless Mouse M-100', 'sku' => 'ELC-MSE-001', 'cat' => 'Electronics', 'cost' => 450, 'price' => 850],
            ['name' => 'USB Keyboard K-200', 'sku' => 'ELC-KBD-002', 'cat' => 'Electronics', 'cost' => 650, 'price' => 1200],
            ['name' => 'HDMI Cable 2m', 'sku' => 'ELC-HDMI-003', 'cat' => 'Electronics', 'cost' => 180, 'price' => 350],
            ['name' => 'Power Bank 10000mAh', 'sku' => 'ELC-PB-004', 'cat' => 'Electronics', 'cost' => 1200, 'price' => 2200],
            ['name' => 'A4 Copy Paper (500 sheets)', 'sku' => 'OFF-PPR-001', 'cat' => 'Office', 'cost' => 320, 'price' => 550],
            ['name' => 'Ball Pen (Box of 50)', 'sku' => 'OFF-PEN-002', 'cat' => 'Office', 'cost' => 150, 'price' => 300],
            ['name' => 'Stapler Heavy Duty', 'sku' => 'OFF-STP-003', 'cat' => 'Office', 'cost' => 280, 'price' => 500],
            ['name' => 'Printer Ink Cartridge', 'sku' => 'OFF-INK-004', 'cat' => 'Office', 'cost' => 900, 'price' => 1600],
            ['name' => 'LED Bulb 9W', 'sku' => 'HWD-BUL-001', 'cat' => 'Hardware', 'cost' => 140, 'price' => 280],
            ['name' => 'Extension Cord 5m', 'sku' => 'HWD-EXT-002', 'cat' => 'Hardware', 'cost' => 350, 'price' => 650],
            ['name' => 'Wall Paint 1L White', 'sku' => 'HWD-PNT-003', 'cat' => 'Hardware', 'cost' => 550, 'price' => 950],
            ['name' => 'PVC Pipe 1 inch (3m)', 'sku' => 'HWD-PVC-004', 'cat' => 'Hardware', 'cost' => 420, 'price' => 750],
        ];

        $products = Product::where('type', 'product')->where('shop_id', $this->shopId)->get();

        foreach ($items as $i => $row) {
            $existing = collect($products)->firstWhere('sku', $row['sku']);
            if ($existing) {
                continue;
            }
            $products->push(Product::create([
                'shop_id' => $this->shopId,
                'name' => $row['name'],
                'sku' => $row['sku'],
                'barcode' => '8900000' . str_pad($i + 1, 6, '0', STR_PAD_LEFT),
                'category_id' => $cat(),
                'unit_id' => $unit(),
                'brand_id' => $brands[$i % count($brands)]->id,
                'purchase_price' => $row['cost'],
                'sale_price' => $row['price'],
                'price' => $row['price'],
                'reorder_level' => 10,
                'initial_stock' => 0,
                'stock' => 0,
                'type' => 'product',
            ]));
        }

        return $products->values()->all();
    }

    private function seedPurchases(array $suppliers, array $products): void
    {
        $purchaseService = $this->purchases;
        $plan = [
            // [daysAgo, supplierIdx, [[productIdx, qty, costMultiplier]], status]
            [55, 0, [[0, 50, 1.0], [1, 40, 1.0], [2, 80, 1.0]], 'received'],
            [50, 1, [[3, 30, 1.0], [4, 100, 1.0], [5, 100, 1.0]], 'received'],
            [45, 2, [[6, 60, 1.0], [7, 40, 1.0], [8, 70, 1.0]], 'received'],
            [40, 3, [[9, 80, 1.0], [10, 50, 1.0], [11, 60, 1.0]], 'received'],
            [35, 0, [[0, 40, 1.05], [1, 30, 1.05], [4, 80, 1.05]], 'received'],
            [28, 1, [[2, 60, 1.05], [3, 25, 1.05], [7, 30, 1.05]], 'received'],
            [20, 2, [[5, 80, 1.05], [6, 50, 1.05], [8, 60, 1.05], [9, 50, 1.05]], 'received'],
            [12, 3, [[10, 40, 1.05], [11, 45, 1.05], [0, 30, 1.05]], 'received'],
            [5, 0, [[1, 25, 1.08], [4, 60, 1.08], [8, 40, 1.08]], 'received'],
            [2, 1, [[2, 40, 1.08], [6, 35, 1.08]], 'draft'],
        ];

        $methods = ['cash', 'bank', 'cash'];

        foreach ($plan as $idx => [$daysAgo, $supIdx, $rows, $status]) {
            $supplier = $suppliers[$supIdx];
            $date = Carbon::now()->subDays($daysAgo);
            $grand = 0;
            $items = [];

            foreach ($rows as [$pIdx, $qty, $mult]) {
                $p = $products[$pIdx];
                $cost = round($p->purchase_price * $mult, 2);
                $line = round($qty * $cost, 2);
                $grand += $line;
                $items[] = [
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'discount' => 0,
                    'tax_percentage' => 0,
                    'total' => $line,
                ];
            }

            $purchase = Purchase::firstOrCreate(
                ['shop_id' => $this->shopId, 'purchase_number' => 'PO-DEMO-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT)],
                [
                    'supplier_id' => $supplier->id,
                    'purchase_date' => $date->toDateString(),
                    'supplier_invoice_no' => 'SUP-INV-' . ($idx + 1) . '-' . $date->format('ymd'),
                    'status' => Purchase::STATUS_DRAFT,
                    'subtotal' => $grand,
                    'total_discount' => 0,
                    'total_tax' => 0,
                    'additional_charges' => 0,
                    'grand_total' => $grand,
                    'amount_paid' => 0,
                    'balance_due' => $grand,
                    'payment_status' => 'unpaid',
                    'notes' => 'Demo purchase',
                ]
            );

            if (!$purchase->wasRecentlyCreated) {
                continue;
            }

            foreach ($items as $item) {
                PurchaseItem::create($item + ['purchase_id' => $purchase->id]);
            }

            if ($status === 'received') {
                $purchaseService->receive($purchase->fresh('items'));

                // Partial/full supplier payments on most purchases
                if ($idx % 3 !== 2) {
                    $paid = $idx % 3 === 0 ? $grand : round($grand * 0.5, 2);
                    $purchase->payments()->create([
                        'shop_id' => $this->shopId,
                        'supplier_id' => $supplier->id,
                        'purchase_id' => $purchase->id,
                        'payment_date' => $date->copy()->addDays(3)->toDateString(),
                        'amount' => $paid,
                        'payment_method' => $methods[$idx % 3],
                        'reference_no' => 'PAY-' . $purchase->id,
                        'note' => 'Demo payment',
                    ]);
                    $purchase->recalculatePaymentStatus();
                }
            }
        }
    }

    private function seedInvoices(array $products): void
    {
        if (Invoice::count() > 0) {
            $this->command->info('Invoices already exist — skipping invoice demo data.');
            return;
        }

        $customers = Customer::where('shop_id', $this->shopId)->get();
        if ($customers->isEmpty()) {
            $this->command->warn('No customers found — skipping invoices.');
            return;
        }

        $methods = ['Cash', 'Bank Transfer', 'JazzCash', 'EasyPaisa'];
        $rng = fn (int $min, int $max) => random_int($min, $max);

        for ($i = 0; $i < 18; $i++) {
            $date = Carbon::now()->subDays($rng(1, 45));
            $customer = $customers->random();
            $lineCount = $rng(1, 3);
            $picked = collect($products)->shuffle()->take($lineCount);

            $subtotal = 0;
            $totalDiscount = 0;
            $totalTax = 0;
            $items = [];

            foreach ($picked as $p) {
                $fresh = $p->fresh();
                $available = (int) ($fresh->stock ?? 0);
                if ($available <= 0) {
                    continue;
                }
                $qty = min($rng(1, 4), $available);
                $price = (float) ($fresh->sale_price ?: $fresh->price);
                $line = round($qty * $price, 2);
                $discount = $rng(0, 1) ? round($line * 0.05, 2) : 0;
                $taxPct = $rng(0, 1) ? 0 : 17;
                $tax = round(($line - $discount) * $taxPct / 100, 2);
                $total = round($line - $discount + $tax, 2);

                $subtotal += $line;
                $totalDiscount += $discount;
                $totalTax += $tax;
                $items[] = [
                    'product_id' => $fresh->id,
                    'description' => $fresh->name,
                    'item_text' => $fresh->name,
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'tax_percentage' => $taxPct,
                    'discount' => $discount,
                    'total' => $total,
                ];
            }

            if (empty($items)) {
                continue;
            }

            $grand = round($subtotal - $totalDiscount + $totalTax, 2);
            $invoice = Invoice::create([
                'shop_id' => $this->shopId,
                'invoice_number' => \App\Helpers\SerialGenerator::generate('invoice', $date->toDateString()),
                'invoice_date' => $date->toDateString(),
                'due_date' => $date->copy()->addDays(15)->toDateString(),
                'customer_id' => $customer->id,
                'show_customer_name' => true,
                'subtotal' => $subtotal,
                'total_tax' => $totalTax,
                'total_discount' => $totalDiscount,
                'shipping' => 0,
                'grand_total' => $grand,
                'returned_amount' => 0,
                'status' => 'Unpaid',
            ]);

            foreach ($items as $item) {
                InvoiceItem::create($item + ['invoice_id' => $invoice->id]);
                $product = Product::find($item['product_id']);
                if ($product) {
                    try {
                        $this->stock->decrease($product, (int) $item['quantity'], StockMovement::TYPE_SALE_OUT, [
                            'reference_type' => Invoice::class,
                            'reference_id' => $invoice->id,
                            'note' => 'Sale - Invoice ' . $invoice->invoice_number,
                        ]);
                    } catch (\Throwable $e) {
                        // skip stock issue — invoice still recorded
                    }
                }
            }

            // Payment pattern: ~55% paid, ~30% partial, ~15% unpaid
            $roll = $rng(1, 100);
            $paid = $roll <= 55 ? $grand : ($roll <= 85 ? round($grand * $rng(30, 70) / 100, 2) : 0);

            if ($paid > 0) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'payment_date' => $date->copy()->addDays($rng(0, 10))->toDateString(),
                    'amount' => $paid,
                    'payment_method' => $methods[$rng(0, 3)],
                    'note' => 'Demo payment',
                ]);
            }

            $balance = max(0, $grand - $paid);
            $invoice->update([
                'amount_paid' => $paid,
                'balance_due' => $balance,
                'status' => $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Unpaid'),
            ]);
        }
    }

    private function seedReturnsAndAdjustments(array $suppliers, array $products): void
    {
        if (PurchaseReturn::count() > 0 || SalesReturn::count() > 0 || StockAdjustment::count() > 0) {
            $this->command->info('Returns/adjustments already exist — skipping.');
            return;
        }

        $purchases = Purchase::where('status', Purchase::STATUS_RECEIVED)->with('items')->get();
        $invoices = Invoice::where('status', '!=', 'Cancelled')->with('items')->get();

        // One purchase return
        if ($purchases->isNotEmpty() && $products) {
            $purchase = $purchases->first();
            $item = $purchase->items->first(fn ($i) => $i->product_id && $i->quantity > 1);
            if ($item) {
                try {
                    $this->returns->createPurchaseReturn([
                        'purchase_id' => $purchase->id,
                        'return_date' => Carbon::now()->subDays(3)->toDateString(),
                        'reason' => 'Damaged goods',
                        'notes' => 'Demo return',
                    ], [['purchase_item_id' => $item->id, 'quantity' => 1]]);
                } catch (\Throwable $e) {
                    // non-fatal for demo data
                }
            }
        }

        // One sales return (restock)
        if ($invoices->isNotEmpty()) {
            foreach ($invoices as $invoice) {
                $item = $invoice->items->first(fn ($i) => $i->product_id && $i->quantity > 0);
                if (!$item) {
                    continue;
                }
                try {
                    $this->returns->createSalesReturn([
                        'invoice_id' => $invoice->id,
                        'return_date' => Carbon::now()->subDays(2)->toDateString(),
                        'reason' => 'Defective product',
                        'notes' => 'Demo sales return',
                    ], [['invoice_item_id' => $item->id, 'quantity' => 1, 'restock' => true]]);
                    break;
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }

        // A few stock adjustments
        $reasons = ['counting_correction', 'damaged', 'found', 'lost'];
        foreach (array_slice($products, 0, 4) as $i => $product) {
            try {
                $direction = $i % 2 === 0 ? 'in' : 'out';
                $this->returns->createAdjustment([
                    'product_id' => $product->id,
                    'adjustment_date' => Carbon::now()->subDays($i + 1)->toDateString(),
                    'direction' => $direction,
                    'quantity' => 2 + $i,
                    'reason' => $reasons[$i % count($reasons)],
                    'notes' => 'Demo adjustment',
                ]);
            } catch (\Throwable $e) {
                // non-fatal
            }
        }
    }
}
