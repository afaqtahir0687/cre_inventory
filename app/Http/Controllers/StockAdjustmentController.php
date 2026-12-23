<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\SystemLog;
use App\Services\ReturnsService;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    public function __construct(private ReturnsService $returns) {}

    public function index(Request $request)
    {
        $query = StockAdjustment::with(['product.category', 'creator'])->latest('adjustment_date')->latest('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }
        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }
        if ($request->filled('from')) {
            $query->whereDate('adjustment_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('adjustment_date', '<=', $request->to);
        }

        $adjustments = $query->paginate(20)->withQueryString();
        $products = Product::where('type', 'product')->orderBy('name')->get(['id', 'name', 'sku']);

        return view('admin.stock_adjustments.index', compact('adjustments', 'products'));
    }

    public function create(Request $request)
    {
        $products = Product::where('type', 'product')->orderBy('name')->get(['id', 'name', 'sku', 'stock']);
        $product = $request->filled('product_id') ? Product::find($request->product_id) : null;

        return view('admin.stock_adjustments.create', compact('products', 'product'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'adjustment_date' => 'required|date',
            'direction' => 'required|in:in,out',
            'quantity' => 'required|numeric|min:0.01',
            'reason' => 'required|in:' . implode(',', array_keys(StockAdjustment::REASONS)),
            'notes' => 'nullable|string|max:500',
        ]);

        // Verify product belongs to current shop
        $shopId = current_shop_id();
        if ($shopId && !Product::where('shop_id', $shopId)->whereKey($validated['product_id'])->exists()) {
            return back()->withInput()->withErrors(['product_id' => __('Invalid product.')]);
        }

        try {
            $adjustment = $this->returns->createAdjustment($validated);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Stock Adjusted',
            'model_type' => 'StockAdjustment',
            'description' => "Stock adjustment for {$adjustment->product->name}: {$adjustment->direction} {$adjustment->quantity} ({$adjustment->reason})"
        ]);

        return redirect()->route('stock_adjustments.index')
            ->with('success', __('Stock adjustment recorded successfully.'));
    }
}
