<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    /**
     * Full stock movement ledger with filters.
     */
    public function index(Request $request)
    {
        $query = StockMovement::with(['product.category', 'user'])->latest('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('note', 'like', "%{$s}%")
                  ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%"));
            });
        }

        $movements = $query->paginate(25)->withQueryString();
        $products = Product::orderBy('name')->get(['id', 'name', 'sku']);

        return view('admin.stock_movements.index', compact('movements', 'products'));
    }
}
