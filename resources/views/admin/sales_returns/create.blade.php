@extends('admin.layouts.app')

@section('title', __('New Sales Return'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-rotate-left text-danger me-2"></i>{{ __('New Sales Return') }}</h2>
    <a href="{{ route('sales_returns.index') }}" class="btn btn-light border"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a>
</div>

<x-card>
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="GET" action="{{ route('sales_returns.create') }}" class="row g-3 mb-4 align-items-end">
        <div class="col-md-5">
            <label class="form-label fw-semibold">{{ __('Invoice') }}</label>
            <select name="invoice_id" class="form-select" onchange="this.form.submit()">
                <option value="">{{ __('Select Invoice') }}</option>
                @foreach($invoices as $inv)
                    <option value="{{ $inv->id }}" {{ $invoice && $invoice->id == $inv->id ? 'selected' : '' }}>
                        {{ $inv->invoice_number }} — {{ $inv->customer->name ?? '---' }} ({{ $inv->invoice_date }})
                    </option>
                @endforeach
            </select>
        </div>
        @if($invoice)
            <div class="col-md-7">
                <div class="text-muted" style="font-size:0.85rem;">
                    {{ __('Customer') }}: <strong>{{ $invoice->customer->name ?? '---' }}</strong> ·
                    {{ __('Invoice Total') }}: <strong>{{ format_currency($invoice->grand_total) }}</strong> ·
                    {{ __('Paid') }}: <strong>{{ format_currency($invoice->amount_paid) }}</strong> ·
                    {{ __('Returned') }}: <strong>{{ format_currency($invoice->returned_amount ?? 0) }}</strong> ·
                    {{ __('Balance Due') }}: <strong class="text-danger">{{ format_currency($invoice->balance_due) }}</strong>
                </div>
            </div>
        @endif
    </form>

    @if($invoice)
    <form method="POST" action="{{ route('sales_returns.store') }}">
        @csrf
        <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">{{ __('Return Date') }}</label>
                <input type="date" name="return_date" class="form-control" value="{{ old('return_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">{{ __('Reason') }}</label>
                <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" placeholder="{{ __('e.g. Defective product, wrong item...') }}">
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">{{ __('Notes') }}</label>
                <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Product') }}</th>
                        <th class="text-center">{{ __('Sold') }}</th>
                        <th class="text-center">{{ __('Returned') }}</th>
                        <th class="text-center" style="width:140px;">{{ __('Return Qty') }}</th>
                        <th class="text-center">{{ __('Unit Price') }}</th>
                        <th class="text-center">{{ __('Restock') }}</th>
                        <th class="text-end">{{ __('Line Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $it)
                    @php $oldQty = old("items.{$loop->index}.quantity"); @endphp
                    <tr>
                        <td class="fw-semibold" style="font-size:0.85rem;">
                            {{ $it['description'] }}
                            <input type="hidden" name="items[{{ $loop->index }}][invoice_item_id]" value="{{ $it['invoice_item_id'] }}">
                        </td>
                        <td class="text-center">{{ rtrim(rtrim(number_format($it['sold_qty'],2),'0'),'.') }}</td>
                        <td class="text-center text-muted">{{ rtrim(rtrim(number_format($it['returned_qty'],2),'0'),'.') }}</td>
                        <td class="text-center">
                            <input type="number" name="items[{{ $loop->index }}][quantity]" class="form-control form-control-sm text-center qty-input"
                                   min="0" max="{{ $it['returnable_qty'] }}" step="0.01"
                                   value="{{ $oldQty ?? 0 }}" data-price="{{ $it['unit_price'] }}">
                        </td>
                        <td class="text-center">{{ format_currency($it['unit_price']) }}</td>
                        <td class="text-center">
                            <input type="hidden" name="items[{{ $loop->index }}][restock]" value="0">
                            <input type="checkbox" name="items[{{ $loop->index }}][restock]" value="1" class="form-check-input" checked>
                        </td>
                        <td class="text-end line-total fw-semibold">0.00</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No returnable items in this invoice.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end fw-bold">{{ __('Return Total') }}</td>
                        <td class="text-end fw-bold" id="grandTotal">0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="text-muted mb-3" style="font-size:0.8rem;">
            <i class="fas fa-info-circle me-1"></i>{{ __('Returned value reduces the invoice balance due. Payments are not modified. Tick "Restock" to add items back to inventory.') }}
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('sales_returns.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-danger fw-semibold"><i class="fas fa-rotate-left me-2"></i>{{ __('Save Return') }}</button>
        </div>
    </form>
    @endif
</x-card>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fmt = n => parseFloat(n || 0).toFixed(2);
    function recalc() {
        let total = 0;
        document.querySelectorAll('.qty-input').forEach(inp => {
            const tr = inp.closest('tr');
            const price = parseFloat(inp.dataset.price || 0);
            const qty = parseFloat(inp.value || 0);
            const line = qty * price;
            total += line;
            tr.querySelector('.line-total').textContent = fmt(line);
        });
        document.getElementById('grandTotal').textContent = fmt(total);
    }
    document.querySelectorAll('.qty-input').forEach(i => i.addEventListener('input', recalc));
    recalc();
});
</script>
@endpush
