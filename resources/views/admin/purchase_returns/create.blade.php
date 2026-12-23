@extends('admin.layouts.app')

@section('title', __('New Purchase Return'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-undo-alt text-warning me-2"></i>{{ __('New Purchase Return') }}</h2>
    <a href="{{ route('purchase_returns.index') }}" class="btn btn-light border"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a>
</div>

<x-card>
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="GET" action="{{ route('purchase_returns.create') }}" class="row g-3 mb-4 align-items-end">
        <div class="col-md-5">
            <label class="form-label fw-semibold">{{ __('Received Purchase') }}</label>
            <select name="purchase_id" class="form-select" onchange="this.form.submit()">
                <option value="">{{ __('Select Purchase') }}</option>
                @foreach($purchases as $p)
                    <option value="{{ $p->id }}" {{ $purchase && $purchase->id == $p->id ? 'selected' : '' }}>
                        {{ $p->purchase_number }} — {{ $p->supplier->name ?? '---' }} ({{ $p->purchase_date->format('d M Y') }})
                    </option>
                @endforeach
            </select>
        </div>
        @if($purchase)
            <div class="col-md-4">
                <div class="text-muted" style="font-size:0.85rem;">
                    {{ __('Supplier') }}: <strong>{{ $purchase->supplier->name ?? '---' }}</strong> ·
                    {{ __('Grand Total') }}: <strong>{{ format_currency($purchase->grand_total) }}</strong>
                </div>
            </div>
        @endif
    </form>

    @if($purchase)
    <form method="POST" action="{{ route('purchase_returns.store') }}">
        @csrf
        <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">{{ __('Return Date') }}</label>
                <input type="date" name="return_date" class="form-control" value="{{ old('return_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">{{ __('Reason') }}</label>
                <input type="text" name="reason" class="form-control" value="{{ old('reason') }}" placeholder="{{ __('e.g. Damaged goods, wrong items...') }}">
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
                        <th class="text-center">{{ __('Received') }}</th>
                        <th class="text-center">{{ __('Returned') }}</th>
                        <th class="text-center" style="width:140px;">{{ __('Return Qty') }}</th>
                        <th class="text-center">{{ __('Unit Cost') }}</th>
                        <th class="text-end">{{ __('Line Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $it)
                    @php $oldQty = old("items.{$loop->index}.quantity"); @endphp
                    <tr>
                        <td class="fw-semibold" style="font-size:0.85rem;">
                            {{ $it['description'] }}
                            <input type="hidden" name="items[{{ $loop->index }}][purchase_item_id]" value="{{ $it['purchase_item_id'] }}">
                        </td>
                        <td class="text-center">{{ rtrim(rtrim(number_format($it['received_qty'],2),'0'),'.') }}</td>
                        <td class="text-center text-muted">{{ rtrim(rtrim(number_format($it['returned_qty'],2),'0'),'.') }}</td>
                        <td class="text-center">
                            <input type="number" name="items[{{ $loop->index }}][quantity]" class="form-control form-control-sm text-center qty-input"
                                   min="0" max="{{ $it['returnable_qty'] }}" step="0.01"
                                   value="{{ $oldQty ?? 0 }}" data-cost="{{ $it['unit_cost'] }}">
                        </td>
                        <td class="text-center unit-cost">{{ format_currency($it['unit_cost']) }}</td>
                        <td class="text-end line-total fw-semibold">0.00</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No returnable items in this purchase.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">{{ __('Return Total') }}</td>
                        <td class="text-end fw-bold" id="grandTotal">0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('purchase_returns.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-warning text-dark fw-semibold"><i class="fas fa-undo-alt me-2"></i>{{ __('Save Return') }}</button>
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
            const cost = parseFloat(inp.dataset.cost || 0);
            const qty = parseFloat(inp.value || 0);
            const line = qty * cost;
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
