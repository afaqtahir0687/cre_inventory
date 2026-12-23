@extends('admin.layouts.app')

@section('title', __('Purchases'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0">{{ __('Purchases') }}</h2>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('purchases.create') }}" class="btn btn-primary-modern text-nowrap">
            <i class="fas fa-plus me-2"></i> {{ __('New Purchase') }}
        </a>
    </div>
</div>

<x-card :padding="false">
    <div class="card-header bg-white py-3">
        <form action="{{ route('purchases.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Search') }}</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Number, supplier, ref...') }}" value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Supplier') }}</label>
                <select name="supplier_id" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
                    <option value="received" {{ request('status') == 'received' ? 'selected' : '' }}>{{ __('Received') }}</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('Payment') }}</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">{{ __('All') }}</option>
                    <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                    <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>{{ __('Partial') }}</option>
                    <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('From') }}</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('To') }}</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary-modern btn-sm flex-fill"><i class="fas fa-filter me-1"></i>{{ __('Filter') }}</button>
                @if(request()->anyFilled(['search','supplier_id','status','payment_status','from','to']))
                    <a href="{{ route('purchases.index') }}" class="btn btn-light btn-sm border"><i class="fas fa-times"></i></a>
                @endif
            </div>
        </form>
    </div>

    <x-table>
        <x-slot name="thead">
            <th class="text-nowrap">{{ __('Purchase #') }}</th>
            <th class="text-nowrap">{{ __('Supplier') }}</th>
            <th class="text-nowrap">{{ __('Date') }}</th>
            <th class="text-nowrap text-end">{{ __('Total') }}</th>
            <th class="text-nowrap text-end">{{ __('Paid') }}</th>
            <th class="text-nowrap text-end">{{ __('Due') }}</th>
            <th class="text-center text-nowrap">{{ __('Status') }}</th>
            <th class="text-center text-nowrap">{{ __('Payment') }}</th>
            <th class="text-end pe-4 text-nowrap">{{ __('Action') }}</th>
        </x-slot>

        @forelse($purchases as $purchase)
        <tr class="align-middle">
            <td>
                <a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-dark text-decoration-none">{{ $purchase->purchase_number }}</a>
                @if($purchase->supplier_invoice_no)
                    <div class="text-muted" style="font-size: 0.72rem;">{{ __('Ref') }}: {{ $purchase->supplier_invoice_no }}</div>
                @endif
            </td>
            <td class="text-nowrap">{{ $purchase->supplier->localized_name ?? '---' }}</td>
            <td class="text-nowrap" style="font-size: 0.85rem;">{{ optional($purchase->purchase_date)->format('d M Y') }}</td>
            <td class="text-end text-nowrap fw-bold">{{ format_currency($purchase->grand_total) }}</td>
            <td class="text-end text-nowrap text-success">{{ format_currency($purchase->amount_paid) }}</td>
            <td class="text-end text-nowrap {{ $purchase->balance_due > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ format_currency($purchase->balance_due) }}</td>
            <td class="text-center">
                @if($purchase->status === 'received')
                    <span class="badge-soft badge-soft-success">{{ __('Received') }}</span>
                @elseif($purchase->status === 'draft')
                    <span class="badge-soft badge-soft-warning">{{ __('Draft') }}</span>
                @else
                    <span class="badge-soft badge-soft-danger">{{ __('Cancelled') }}</span>
                @endif
            </td>
            <td class="text-center">
                @if($purchase->payment_status === 'paid')
                    <span class="badge-soft badge-soft-success">{{ __('Paid') }}</span>
                @elseif($purchase->payment_status === 'partial')
                    <span class="badge-soft badge-soft-info">{{ __('Partial') }}</span>
                @else
                    <span class="badge-soft badge-soft-secondary">{{ __('Unpaid') }}</span>
                @endif
            </td>
            <td class="text-end pe-4">
                <div class="dropdown">
                    <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-ellipsis-v text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><a class="dropdown-item py-2" href="{{ route('purchases.show', $purchase) }}"><i class="fas fa-eye me-2 text-secondary"></i> {{ __('View') }}</a></li>
                        <li><a class="dropdown-item py-2" href="{{ route('purchases.print', $purchase) }}" target="_blank"><i class="fas fa-print me-2 text-secondary"></i> {{ __('Print') }}</a></li>
                        @if(!$purchase->isCancelled())
                            <li><a class="dropdown-item py-2" href="{{ route('purchases.edit', $purchase) }}"><i class="fas fa-edit me-2 text-info"></i> {{ __('Edit') }}</a></li>
                            @if($purchase->isDraft())
                                <li>
                                    <form action="{{ route('purchases.receive', $purchase) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 text-success"><i class="fas fa-box-open me-2"></i> {{ __('Receive') }}</button>
                                    </form>
                                </li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('purchases.cancel', $purchase) }}" method="POST" class="d-inline delete-form">
                                    @csrf
                                    <button type="submit" class="dropdown-item py-2 text-danger"><i class="fas fa-ban me-2"></i> {{ __('Cancel Purchase') }}</button>
                                </form>
                            </li>
                        @endif
                    </ul>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center py-5 text-muted">
                <i class="fas fa-shopping-cart fa-3x mb-3 d-block opacity-25"></i>
                <h5 class="text-muted">{{ __('No purchases found.') }}</h5>
                <a href="{{ route('purchases.create') }}" class="btn btn-primary-modern btn-sm mt-2"><i class="fas fa-plus me-1"></i> {{ __('New Purchase') }}</a>
            </td>
        </tr>
        @endforelse
    </x-table>

    @if($purchases->hasPages())
        <div class="card-footer bg-transparent border-top p-4">
            {{ $purchases->links('pagination::bootstrap-5') }}
        </div>
    @endif
</x-card>
@endsection
