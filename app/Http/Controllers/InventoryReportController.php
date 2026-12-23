<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class InventoryReportController extends Controller
{
    /**
     * Stock report: per-product stock, reorder level, status and
     * inventory valuation at PURCHASE COST (stock * purchase_price).
     */
    public function stock(Request $request)
    {
        $query = Product::where('type', 'product')->with(['category', 'unit', 'brand']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")->orWhere('barcode', 'like', "%{$s}%");
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('stock_status')) {
            match ($request->stock_status) {
                'out' => $query->where(function ($q) { $q->whereNull('stock')->orWhere('stock', '<=', 0); }),
                'low' => $query->where('stock', '>', 0)->where(function ($q) {
                    $q->where(function ($s) {
                        $s->whereNotNull('reorder_level')->where('reorder_level', '>', 0)
                          ->whereColumn('stock', '<=', 'reorder_level');
                    })->orWhere(function ($s) {
                        $s->where(function ($x) { $x->whereNull('reorder_level')->orWhere('reorder_level', '<=', 0); })
                          ->where('stock', '<=', 5);
                    });
                }),
                'in' => $query->where('stock', '>', 5),
                default => null,
            };
        }

        $products = $query->orderBy('name')->paginate(25)->withQueryString();
        $categories = Category::where('status', true)->orderBy('name')->get();

        // Totals across ALL matching products (not just the page)
        $totals = Product::where('type', 'product')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(stock),0) as qty, COALESCE(SUM(stock * COALESCE(purchase_price,0)),0) as value')
            ->first();

        return view('admin.inventory.reports.stock', compact('products', 'categories', 'totals'));
    }
}
