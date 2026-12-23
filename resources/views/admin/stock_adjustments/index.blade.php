@extends('admin.layouts.app')

@section('title', __('Stock Adjustments'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-sliders-h text-info me-2"></i>{{ __('Stock Adjustments') }}</h2>
    @if(shop_has_module('stock_adjustments'))
    <a href="{{ route('stock_adjustments.create') }}" class="btn btn-primary-modern"><i class="fas fa-plus me-2"></i>{{ __('New Adjustment') }}</a>
    @endif
</div>

<x-card :padding="false">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Product') }}</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Direction') }}</label>
                <select name="direction" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="in" {{ request('direction') === 'in' ? 'selected' : '' }}>{{ __('Increase') }}</option>
                    <option value="out" {{ request('direction') === 'out' ? 'selected' : '' }}>{{ __('Decrease') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Reason') }}</label>
                <select name="reason" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach(\App\Models\StockAdjustment::REASONS as $key => $label)
                        <option value="{{ $key }}" {{ request('reason') === $key ? 'selected' : '' }}>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('From') }}</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('To') }}</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button class="btn btn-primary-modern btn-sm flex-fill"><i class="fas fa-filter"></i></button>
                <a href="{{ route('stock_adjustments.index') }}" class="btn btn-light btn-sm border"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
    <x-table>
        <x-slot name="thead">
            <th>{{ __('Date') }}</th><th>{{ __('Product') }}</th><th>{{ __('Direction') }}</th>
            <th class="text-center">{{ __('Qty') }}</th><th class="text-center">{{ __('Before') }}</th>
            <th class="text-center">{{ __('After') }}</th><th>{{ __('Reason') }}</th><th>{{ __('By') }}</th>
        </x-slot>
        @forelse($adjustments as $adj)
        <tr>
            <td class="text-nowrap">{{ $adj->adjustment_date->format('d M Y') }}</td>
            <td class="fw-semibold" style="font-size:0.85rem;">{{ $adj->product->name ?? '---' }} <span class="text-muted">({{ $adj->product->sku ?? '' }})</span></td>
            <td><span class="badge-soft badge-soft-{{ $adj->direction === 'in' ? 'success' : 'danger' }}">{{ $adj->direction === 'in' ? __('Increase') : __('Decrease') }}</span></td>
            <td class="text-center fw-bold">{{ rtrim(rtrim(number_format((float)$adj->quantity,2),'0'),'.') }}</td>
            <td class="text-center">{{ $adj->stock_before }}</td>
            <td class="text-center fw-semibold">{{ $adj->stock_after }}</td>
            <td style="font-size:0.82rem;">{{ __($adj->reason_label ?? \App\Models\StockAdjustment::REASONS[$adj->reason] ?? $adj->reason) }}{{ $adj->notes ? ' — ' . $adj->notes : '' }}</td>
            <td style="font-size:0.82rem;">{{ $adj->creator->name ?? '---' }}</td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-5 text-muted">{{ __('No stock adjustments yet.') }}</td></tr>
        @endforelse
    </x-table>
    @if($adjustments->hasPages())
        <div class="card-footer bg-transparent border-top p-4">{{ $adjustments->links('pagination::bootstrap-5') }}</div>
    @endif
</x-card>
@endsection
