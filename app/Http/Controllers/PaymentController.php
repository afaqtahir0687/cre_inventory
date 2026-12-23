<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice)
    {
        if (strtolower($invoice->status) === 'cancelled') {
            return redirect()->back()->with('error', 'Cannot record payment for a cancelled invoice.');
        }

        $request->validate([
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
        ]);

        $invoice->payments()->create($request->all());

        $totalPaid = $invoice->payments()->sum('amount');
        $returned = (float) ($invoice->returned_amount ?? 0);
        $invoice->amount_paid = $totalPaid;
        // Returned value reduces the amount owed without touching payments.
        $invoice->balance_due = max(0, (float)$invoice->grand_total - $totalPaid - $returned);

        if ($invoice->balance_due <= 0) {
            $invoice->status = 'Paid';
        } elseif ($invoice->amount_paid > 0) {
            $invoice->status = 'Partially Paid';
        }

        $invoice->save();

        return redirect()->back()->with('success', 'Payment recorded successfully.');
    }
}
