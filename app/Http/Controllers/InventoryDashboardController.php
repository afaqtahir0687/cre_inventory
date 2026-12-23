<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryDashboardController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        // ---- Stock overview (current, not date-bound) ----
        $stockStats = Product::where('type', 'product')
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(stock),0) as total_qty')
            ->selectRaw('COALESCE(SUM(stock * COALESCE(purchase_price,0)),0) as stock_value')
            ->selectRaw('SUM(CASE WHEN stock IS NULL OR stock <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN stock > 0 AND (reorder_level > 0 AND stock <= reorder_level) THEN 1 ELSE 0 END) as low_by_reorder')
            ->first();

        $lowStockCount = Product::where('type', 'product')->where('stock', '>', 0)
            ->where(function ($q) {
                $q->where(function ($s) {
                    $s->whereNotNull('reorder_level')->where('reorder_level', '>', 0)
                      ->whereColumn('stock', '<=', 'reorder_level');
                })->orWhere(function ($s) {
                    $s->where(function ($x) { $x->whereNull('reorder_level')->orWhere('reorder_level', '<=', 0); })
                      ->where('stock', '<=', 5);
                });
            })->count();

        $outOfStockCount = (int) ($stockStats->out_of_stock ?? 0);

        // ---- Transaction totals in range ----
        $purchasesTotal = (float) Purchase::where('status', '!=', Purchase::STATUS_CANCELLED)
            ->whereBetween('purchase_date', [$from, $to])->sum('grand_total');
        $purchaseReturnsTotal = (float) PurchaseReturn::where('status', 'active')
            ->whereBetween('return_date', [$from, $to])->sum('grand_total');
        $salesTotal = (float) Invoice::where('status', '!=', 'Cancelled')
            ->whereBetween('invoice_date', [$from, $to])->sum('grand_total');
        $salesReturnsTotal = (float) SalesReturn::where('status', 'active')
            ->whereBetween('return_date', [$from, $to])->sum('grand_total');

        // ---- Recent records ----
        $recentMovements = StockMovement::with('product')->latest('id')->limit(10)->get();
        $recentPurchases = Purchase::with('supplier')->latest('id')->limit(6)->get();
        $recentSales = Invoice::with('customer')->latest('id')->limit(6)->get();

        // ---- Chart: last 6 months purchases vs sales ----
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $chartLabels = $months->map(fn ($m) => $m->format('M Y'))->all();

        $purchaseSeries = $months->map(fn ($m) => (float) Purchase::where('status', '!=', Purchase::STATUS_CANCELLED)
            ->whereYear('purchase_date', $m->year)->whereMonth('purchase_date', $m->month)->sum('grand_total'))->all();
        $salesSeries = $months->map(fn ($m) => (float) Invoice::where('status', '!=', 'Cancelled')
            ->whereYear('invoice_date', $m->year)->whereMonth('invoice_date', $m->month)->sum('grand_total'))->all();

        // ---- Top selling products in range ----
        $topProducts = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoices.status', '!=', 'Cancelled')
            ->whereBetween('invoices.invoice_date', [$from, $to])
            ->select('invoice_items.description', DB::raw('SUM(invoice_items.quantity) as qty'), DB::raw('SUM(invoice_items.total) as total'))
            ->groupBy('invoice_items.description')
            ->orderByDesc('qty')
            ->limit(8)
            ->get();

        // ---- Low stock list ----
        $lowStockProducts = Product::where('type', 'product')->where('stock', '>', 0)
            ->where(function ($q) {
                $q->where(function ($s) {
                    $s->whereNotNull('reorder_level')->where('reorder_level', '>', 0)
                      ->whereColumn('stock', '<=', 'reorder_level');
                })->orWhere(function ($s) {
                    $s->where(function ($x) { $x->whereNull('reorder_level')->orWhere('reorder_level', '<=', 0); })
                      ->where('stock', '<=', 5);
                });
            })->with('unit')->orderBy('stock')->limit(8)->get();

        return view('admin.inventory.dashboard', [
            'from' => $from, 'to' => $to,
            'totalProducts' => (int) ($stockStats->total_products ?? 0),
            'totalQty' => (float) ($stockStats->total_qty ?? 0),
            // Valuation = SUM(stock * purchase_price) — purchase cost, NOT sale price.
            'stockValue' => (float) ($stockStats->stock_value ?? 0),
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'purchasesTotal' => $purchasesTotal,
            'purchaseReturnsTotal' => $purchaseReturnsTotal,
            'salesTotal' => $salesTotal,
            'salesReturnsTotal' => $salesReturnsTotal,
            'recentMovements' => $recentMovements,
            'recentPurchases' => $recentPurchases,
            'recentSales' => $recentSales,
            'chartLabels' => $chartLabels,
            'purchaseSeries' => $purchaseSeries,
            'salesSeries' => $salesSeries,
            'topProducts' => $topProducts,
            'lowStockProducts' => $lowStockProducts,
            'range' => $request->get('range', 'month'),
        ]);
    }

    private function dateRange(Request $request): array
    {
        $today = now()->toDateString();
        return match ($request->get('range', 'month')) {
            'today' => [$today, $today],
            'week' => [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()],
            'year' => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
            'custom' => [
                $request->filled('from') ? Carbon::parse($request->from)->toDateString() : now()->startOfMonth()->toDateString(),
                $request->filled('to') ? Carbon::parse($request->to)->toDateString() : $today,
            ],
            default => [now()->startOfMonth()->toDateString(), $today], // month
        };
    }
}
