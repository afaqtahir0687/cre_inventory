@extends('admin.layouts.app')

@section('title', __('Sales Returns'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-rotate-left text-danger me-2"></i>{{ __('Sales Returns') }}</h2>
    @if(shop_has_module('sales_returns'))
    <a href="{{ route('sales_returns.create') }}" class="btn btn-primary-modern"><i class="fas fa-plus me-2"></i>{{ __('New Return') }}</a>
    @endif
</div>

<x-card :padding="false">
    <div class="card-header bg-white py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Search') }}</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Return #, customer, invoice #...') }}" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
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
                <a href="{{ route('sales_returns.index') }}" class="btn btn-light btn-sm border"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
    <x-table>
        <x-slot name="thead">
            <th>{{ __('Return #') }}</th><th>{{ __('Invoice #') }}</th><th>{{ __('Customer') }}</th>
            <th>{{ __('Date') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th>
        </x-slot>
        @forelse($returns as $ret)
        @php $sc = $ret->status === 'active' ? 'success' : 'danger'; @endphp
        <tr>
            <td class="fw-semibold">{{ $ret->return_number }}</td>
            <td>@if($ret->invoice)<a href="{{ route('invoices.show', $ret->invoice) }}" class="text-decoration-none">{{ $ret->invoice->invoice_number }}</a>@else<span class="text-muted">---</span>@endif</td>
            <td style="font-size:0.85rem;">{{ $ret->customer->name ?? '---' }}</td>
            <td class="text-nowrap">{{ $ret->return_date->format('d M Y') }}</td>
            <td class="text-end fw-semibold">{{ format_currency($ret->grand_total) }}</td>
            <td><span class="badge-soft badge-soft-{{ $sc }}">{{ __(ucfirst($ret->status)) }}</span></td>
            <td class="text-end"><a href="{{ route('sales_returns.show', $ret) }}" class="btn btn-light btn-sm border">{{ __('View') }}</a></td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center py-5 text-muted">{{ __('No sales returns yet.') }}</td></tr>
        @endforelse
    </x-table>
    @if($returns->hasPages())
        <div class="card-footer bg-transparent border-top p-4">{{ $returns->links('pagination::bootstrap-5') }}</div>
    @endif
</x-card>
@endsection
