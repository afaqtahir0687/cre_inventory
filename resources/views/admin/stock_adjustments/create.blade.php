@extends('admin.layouts.app')

@section('title', __('New Stock Adjustment'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-sliders-h text-info me-2"></i>{{ __('New Stock Adjustment') }}</h2>
    <a href="{{ route('stock_adjustments.index') }}" class="btn btn-light border"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a>
</div>

<x-card>
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('stock_adjustments.store') }}" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('Product') }} <span class="text-danger">*</span></label>
            <select name="product_id" id="product_id" class="form-select" required>
                <option value="">{{ __('Select Product') }}</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" data-stock="{{ (int)($p->stock ?? 0) }}" {{ old('product_id', $product->id ?? '') == $p->id ? 'selected' : '' }}>
                        {{ $p->name }} ({{ $p->sku }}) — {{ __('Stock') }}: {{ (int)($p->stock ?? 0) }}
                    </option>
                @endforeach
            </select>
            <div class="form-text" id="currentStockText"></div>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">{{ __('Date') }}</label>
            <input type="date" name="adjustment_date" class="form-control" value="{{ old('adjustment_date', date('Y-m-d')) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">{{ __('Direction') }} <span class="text-danger">*</span></label>
            <select name="direction" class="form-select" required>
                <option value="in" {{ old('direction') === 'in' ? 'selected' : '' }}>{{ __('Increase Stock') }}</option>
                <option value="out" {{ old('direction') === 'out' ? 'selected' : '' }}>{{ __('Decrease Stock') }}</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">{{ __('Quantity') }} <span class="text-danger">*</span></label>
            <input type="number" name="quantity" class="form-control" min="0.01" step="0.01" value="{{ old('quantity') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">{{ __('Reason') }} <span class="text-danger">*</span></label>
            <select name="reason" class="form-select" required>
                <option value="">{{ __('Select Reason') }}</option>
                @foreach(\App\Models\StockAdjustment::REASONS as $key => $label)
                    <option value="{{ $key }}" {{ old('reason') === $key ? 'selected' : '' }}>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">{{ __('Notes') }}</label>
            <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="500">
        </div>
        <div class="col-12 d-flex justify-content-end gap-2">
            <a href="{{ route('stock_adjustments.index') }}" class="btn btn-light border">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary-modern"><i class="fas fa-save me-2"></i>{{ __('Save Adjustment') }}</button>
        </div>
    </form>
</x-card>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('product_id');
    const txt = document.getElementById('currentStockText');
    function upd() {
        const opt = sel.options[sel.selectedIndex];
        txt.textContent = opt && opt.dataset.stock !== undefined ? '{{ __('Current stock') }}: ' + opt.dataset.stock : '';
    }
    sel.addEventListener('change', upd);
    upd();
});
</script>
@endpush
