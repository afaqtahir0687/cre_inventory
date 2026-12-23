@extends('admin.layouts.app')

@section('title', __('Stock Report'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-clipboard-list text-primary me-2"></i>{{ __('Stock Report') }}</h2>
    <button onclick="window.print()" class="btn btn-light border"><i class="fas fa-print me-2"></i>{{ __('Print') }}</button>
</div>

<x-card :padding="false">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Search') }}</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Name, SKU, barcode...') }}" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Category') }}</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->localized_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Stock Status') }}</label>
                <select name="stock_status" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="in" {{ request('stock_status') == 'in' ? 'selected' : '' }}>{{ __('In Stock') }}</option>
                    <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>{{ __('Low Stock') }}</option>
                    <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>{{ __('Out of Stock') }}</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary-modern btn-sm flex-fill"><i class="fas fa-filter me-1"></i>{{ __('Filter') }}</button>
                <a href="{{ route('inventory.reports.stock') }}" class="btn btn-light btn-sm border"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>

    <div class="p-3 bg-light-subtle border-bottom d-flex gap-4" style="font-size:0.85rem;">
        <span><strong>{{ __('Products') }}:</strong> {{ number_format($totals->cnt ?? 0) }}</span>
        <span><strong>{{ __('Total Qty') }}:</strong> {{ number_format((float)($totals->qty ?? 0)) }}</span>
        <span><strong>{{ __('Stock Value (Purchase Cost)') }}:</strong> {{ format_currency($totals->value ?? 0) }}</span>
    </div>

    <x-table>
        <x-slot name="thead">
            <th>{{ __('Product') }}</th>
            <th class="text-nowrap">{{ __('Category') }}</th>
            <th class="text-center">{{ __('Stock') }}</th>
            <th class="text-center">{{ __('Reorder Level') }}</th>
            <th class="text-center">{{ __('Purchase Cost') }}</th>
            <th class="text-end">{{ __('Stock Value') }}</th>
            <th class="text-center">{{ __('Status') }}</th>
        </x-slot>
        @forelse($products as $product)
        @php
            $qty = (float) ($product->stock ?? 0);
            $isOut = $qty <= 0;
            $isLow = !$isOut && (($product->reorder_level && $qty <= $product->reorder_level) || (!$product->reorder_level && $qty <= 5));
        @endphp
        <tr>
            <td>
                <div class="fw-semibold" style="font-size:0.85rem;">{{ $product->name }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $product->sku }}{{ $product->barcode ? ' · ' . $product->barcode : '' }}</div>
            </td>
            <td class="text-nowrap" style="font-size:0.82rem;">{{ $product->category->localized_name ?? '---' }}</td>
            <td class="text-center fw-bold">{{ number_format($qty) }}{{ $product->unit ? ' ' . $product->unit->localized_name : '' }}</td>
            <td class="text-center text-muted">{{ $product->reorder_level ?? '—' }}</td>
            <td class="text-center">{{ format_currency($product->purchase_price ?? 0) }}</td>
            <td class="text-end fw-bold">{{ format_currency($qty * (float)($product->purchase_price ?? 0)) }}</td>
            <td class="text-center">
                @if($isOut)<span class="badge-soft badge-soft-danger">{{ __('Out of Stock') }}</span>
                @elseif($isLow)<span class="badge-soft badge-soft-warning">{{ __('Low Stock') }}</span>
                @else<span class="badge-soft badge-soft-success">{{ __('In Stock') }}</span>@endif
            </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-5 text-muted">{{ __('No products found.') }}</td></tr>
        @endforelse
    </x-table>
    @if($products->hasPages())
        <div class="card-footer bg-transparent border-top p-4">{{ $products->links('pagination::bootstrap-5') }}</div>
    @endif
</x-card>
@endsection
