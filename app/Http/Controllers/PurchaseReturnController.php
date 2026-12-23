<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SystemLog;
use App\Services\ReturnsService;
use Illuminate\Http\Request;

class PurchaseReturnController extends Controller
{
    public function __construct(private ReturnsService $returns) {}

    public function index(Request $request)
    {
        $query = PurchaseReturn::with(['supplier', 'purchase'])->latest('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('return_number', 'like', "%{$s}%")
                  ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from')) {
            $query->whereDate('return_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('return_date', '<=', $request->to);
        }

        $returns = $query->paginate(15)->withQueryString();
        return view('admin.purchase_returns.index', compact('returns'));
    }

    public function create(Request $request)
    {
        $purchase = null;
        $items = collect();

        if ($request->filled('purchase_id')) {
            $purchase = Purchase::with('items.product')->find($request->purchase_id);
            if ($purchase && $purchase->isReceived()) {
                $items = collect($this->returns->purchaseReturnableItems($purchase));
            } else {
                $purchase = null;
            }
        }

        // Only received purchases are returnable
        $purchases = Purchase::where('status', Purchase::STATUS_RECEIVED)
            ->with('supplier')
            ->latest('id')
            ->get(['id', 'purchase_number', 'supplier_id', 'purchase_date']);

        return view('admin.purchase_returns.create', compact('purchases', 'purchase', 'items'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'return_date' => 'required|date',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        try {
            $return = $this->returns->createPurchaseReturn($validated, $validated['items']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created',
            'model_type' => 'PurchaseReturn',
            'description' => "Created Purchase Return: {$return->return_number}"
        ]);

        return redirect()->route('purchase_returns.show', $return)
            ->with('success', __('Purchase return created successfully.'));
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load(['supplier', 'purchase', 'items.product.unit', 'creator']);
        return view('admin.purchase_returns.show', ['return' => $purchaseReturn]);
    }

    public function cancel(PurchaseReturn $purchaseReturn)
    {
        $this->returns->cancelPurchaseReturn($purchaseReturn);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Cancelled',
            'model_type' => 'PurchaseReturn',
            'description' => "Cancelled Purchase Return: {$purchaseReturn->return_number}"
        ]);

        return redirect()->route('purchase_returns.show', $purchaseReturn)
            ->with('success', __('Purchase return cancelled. Stock restored.'));
    }
}
