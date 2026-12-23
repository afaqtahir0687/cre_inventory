@extends('admin.layouts.app')

@section('title', __('Stock Movements'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-exchange-alt text-info me-2"></i>{{ __('Stock Movements') }}</h2>
    <span class="text-muted" style="font-size:0.85rem;">{{ __('Append-only ledger — every stock change is recorded here.') }}</span>
</div>

<x-card :padding="false">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Search') }}</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Product, SKU, note...') }}" value="{{ request('search') }}">
            </div>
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
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Type') }}</label>
                <select name="movement_type" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach(\App\Models\StockMovement::TYPES as $t)
                        <option value="{{ $t }}" {{ request('movement_type') === $t ? 'selected' : '' }}>{{ __(ucwords(str_replace('_',' ',$t))) }}</option>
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
        </form>
        <div class="d-flex gap-2 mt-2">
            <button class="btn btn-primary-modern btn-sm"><i class="fas fa-filter me-1"></i>{{ __('Filter') }}</button>
            <a href="{{ route('stock_movements.index') }}" class="btn btn-light btn-sm border"><i class="fas fa-times"></i></a>
        </div>
    </div>
    <x-table>
        <x-slot name="thead">
            <th>{{ __('Date') }}</th><th>{{ __('Product') }}</th><th>{{ __('Type') }}</th>
            <th class="text-center">{{ __('Qty Change') }}</th><th class="text-center">{{ __('Balance After') }}</th>
            <th class="text-center">{{ __('Unit Cost') }}</th><th>{{ __('Reference / Note') }}</th><th>{{ __('By') }}</th>
        </x-slot>
        @forelse($movements as $m)
        @php $isIn = $m->qty_change >= 0; @endphp
        <tr>
            <td class="text-nowrap" style="font-size:0.82rem;">{{ $m->created_at?->format('d M Y H:i') }}</td>
            <td class="fw-semibold" style="font-size:0.85rem;">
                {{ $m->product->name ?? '---' }}
                <span class="text-muted d-block" style="font-size:0.72rem;">{{ $m->product->sku ?? '' }}</span>
            </td>
            <td><span class="badge-soft badge-soft-{{ $isIn ? 'success' : 'danger' }}" style="font-size:0.72rem;">{{ __(ucwords(str_replace('_',' ',$m->movement_type))) }}</span></td>
            <td class="text-center fw-bold {{ $isIn ? 'text-success' : 'text-danger' }}">{{ $isIn ? '+' : '' }}{{ $m->qty_change }}</td>
            <td class="text-center">{{ $m->balance_after }}</td>
            <td class="text-center">{{ $m->unit_cost !== null ? format_currency($m->unit_cost) : '—' }}</td>
            <td style="font-size:0.8rem;" class="text-muted">{{ $m->note ?? '—' }}</td>
            <td style="font-size:0.82rem;">{{ $m->user->name ?? '---' }}</td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center py-5 text-muted">{{ __('No stock movements found.') }}</td></tr>
        @endforelse
    </x-table>
    @if($movements->hasPages())
        <div class="card-footer bg-transparent border-top p-4">{{ $movements->links('pagination::bootstrap-5') }}</div>
    @endif
</x-card>
@endsection
