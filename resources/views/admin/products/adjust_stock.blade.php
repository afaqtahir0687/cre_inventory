@extends('admin.layouts.app')

@section('title', __('Adjust Stock'))

@section('content')
<div class="d-flex align-items-center mb-4">
    <a href="{{ route('products.show', $product) }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" title="{{ __('Back') }}">
        <i class="fas fa-arrow-left text-muted"></i>
    </a>
    <div>
        <h3 class="fw-bold text-dark mb-0">{{ __('Adjust Stock') }}</h3>
        <div class="text-muted">{{ tdb($product->name) }} — SKU: <span class="font-monospace">{{ $product->sku }}</span></div>
    </div>
</div>

<x-card>
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="p-3 rounded-3 bg-light-subtle border text-center">
                <div class="text-muted" style="font-size: 0.8rem;">{{ __('Current Stock') }}</div>
                <div class="fw-bold text-dark fs-4">{{ (int) $product->stock }}</div>
            </div>
        </div>
    </div>

    <form action="{{ route('products.adjust_stock.store', $product) }}" method="POST">
        @csrf

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Direction') }} <span class="text-danger">*</span></label>
                <select name="direction" class="form-select @error('direction') is-invalid @enderror" required>
                    <option value="in" {{ old('direction', 'in') == 'in' ? 'selected' : '' }}>{{ __('Increase Stock (+)') }}</option>
                    <option value="out" {{ old('direction') == 'out' ? 'selected' : '' }}>{{ __('Decrease Stock (-)') }}</option>
                </select>
                @error('direction')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Quantity') }} <span class="text-danger">*</span></label>
                <input type="number" min="1" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                @error('quantity')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Unit Cost') }}</label>
                <input type="text" class="form-control bg-light" readonly value="{{ format_currency($product->purchase_price ?? 0) }}">
            </div>

            <div class="col-12 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Reason') }} <span class="text-danger">*</span></label>
                <textarea name="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" placeholder="{{ __('e.g. Stock count correction, damaged goods, supplier return...') }}" required>{{ old('reason') }}</textarea>
                @error('reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="text-muted">{{ __('This will be recorded in the stock movement history.') }}</small>
            </div>
        </div>

        <div class="alert alert-warning border-0 py-2 small d-flex align-items-center">
            <i class="fas fa-exclamation-triangle me-2"></i>
            {{ __('Manual adjustments are permanent ledger entries. Decreasing below zero is blocked unless negative stock is enabled in settings.') }}
        </div>

        <div class="text-end border-top pt-3 mt-3">
            <a href="{{ route('products.show', $product) }}" class="btn btn-secondary me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-warning">
                <i class="fas fa-check me-1"></i> {{ __('Apply Adjustment') }}
            </button>
        </div>
    </form>
</x-card>
@endsection
