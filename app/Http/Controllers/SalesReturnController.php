<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\SalesReturn;
use App\Models\SystemLog;
use App\Services\ReturnsService;
use Illuminate\Http\Request;

class SalesReturnController extends Controller
{
    public function __construct(private ReturnsService $returns) {}

    public function index(Request $request)
    {
        $query = SalesReturn::with(['customer', 'invoice'])->latest('id');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('return_number', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_number', 'like', "%{$s}%"));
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
        return view('admin.sales_returns.index', compact('returns'));
    }

    public function create(Request $request)
    {
        $invoice = null;
        $items = collect();

        if ($request->filled('invoice_id')) {
            $invoice = Invoice::with('items.product')->find($request->invoice_id);
            if ($invoice && strtolower((string) $invoice->status) !== 'cancelled') {
                $items = collect($this->returns->invoiceReturnableItems($invoice));
            } else {
                $invoice = null;
            }
        }

        $invoices = Invoice::where('status', '!=', 'Cancelled')
            ->with('customer')
            ->latest('id')
            ->get(['id', 'invoice_number', 'customer_id', 'invoice_date', 'grand_total']);

        return view('admin.sales_returns.create', compact('invoices', 'invoice', 'items'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'return_date' => 'required|date',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.invoice_item_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.restock' => 'nullable|boolean',
        ]);

        // Normalize restock flags
        foreach ($validated['items'] as &$row) {
            $row['restock'] = !empty($row['restock']);
        }

        try {
            $return = $this->returns->createSalesReturn($validated, $validated['items']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created',
            'model_type' => 'SalesReturn',
            'description' => "Created Sales Return: {$return->return_number}"
        ]);

        return redirect()->route('sales_returns.show', $return)
            ->with('success', __('Sales return created successfully.'));
    }

    public function show(SalesReturn $salesReturn)
    {
        $salesReturn->load(['customer', 'invoice', 'items.product.unit', 'creator']);
        return view('admin.sales_returns.show', ['return' => $salesReturn]);
    }

    public function cancel(SalesReturn $salesReturn)
    {
        $this->returns->cancelSalesReturn($salesReturn);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Cancelled',
            'model_type' => 'SalesReturn',
            'description' => "Cancelled Sales Return: {$salesReturn->return_number}"
        ]);

        return redirect()->route('sales_returns.show', $salesReturn)
            ->with('success', __('Sales return cancelled.'));
    }
}
