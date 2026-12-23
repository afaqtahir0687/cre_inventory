<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use App\Models\SystemLog;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $suppliers = $query->paginate(15)->withQueryString();
        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('admin.suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateSupplier($request);
        $validated['is_active'] = $request->has('is_active');

        $supplier = Supplier::create($validated);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created',
            'model_type' => 'Supplier',
            'description' => "Created Supplier: {$supplier->name}"
        ]);

        return redirect()->route('suppliers.index')->with('success', __('Supplier created successfully.'));
    }

    public function show(Supplier $supplier)
    {
        // Only non-cancelled purchases count toward the payable balance.
        $purchases = Purchase::where('supplier_id', $supplier->id)
            ->where('status', '!=', Purchase::STATUS_CANCELLED)
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15);

        $payments = SupplierPayment::where('supplier_id', $supplier->id)
            ->with('purchase', 'creator')
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15, ['*'], 'payments_page');

        $totalPurchases = (float) Purchase::where('supplier_id', $supplier->id)
            ->where('status', '!=', Purchase::STATUS_CANCELLED)
            ->sum('grand_total');

        $totalPaid = (float) SupplierPayment::where('supplier_id', $supplier->id)->sum('amount');
        $outstanding = (float) $supplier->opening_balance + $totalPurchases - $totalPaid;

        return view('admin.suppliers.show', compact(
            'supplier', 'purchases', 'payments', 'totalPurchases', 'totalPaid', 'outstanding'
        ));
    }

    public function edit(Supplier $supplier)
    {
        return view('admin.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $this->validateSupplier($request);
        $validated['is_active'] = $request->has('is_active');

        $supplier->update($validated);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated',
            'model_type' => 'Supplier',
            'description' => "Updated Supplier: {$supplier->name}"
        ]);

        return redirect()->route('suppliers.index')->with('success', __('Supplier updated successfully.'));
    }

    public function destroy(Supplier $supplier)
    {
        $name = $supplier->name;
        $supplier->delete();

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted',
            'model_type' => 'Supplier',
            'description' => "Deleted Supplier: {$name}"
        ]);

        return redirect()->route('suppliers.index')->with('success', __('Supplier deleted successfully.'));
    }

    private function validateSupplier(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'tax_id' => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);
    }
}
