@extends('admin.layouts.app')

@section('title', $supplier->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <a href="{{ route('suppliers.index') }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
            <i class="fas fa-arrow-left text-muted"></i>
        </a>
        <div>
            <h3 class="fw-bold text-dark mb-0">{{ $supplier->localized_name }}</h3>
            @if($supplier->company_name)
                <div class="text-muted">{{ $supplier->company_name }}</div>
            @endif
        </div>
        @if($supplier->is_active)
            <span class="badge-soft badge-soft-success ms-3">{{ __('Active') }}</span>
        @else
            <span class="badge-soft badge-soft-secondary ms-3">{{ __('Inactive') }}</span>
        @endif
    </div>
    <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-primary-modern">
        <i class="fas fa-edit me-2"></i> {{ __('Edit Supplier') }}
    </a>
</div>

<div class="row g-4">
    <!-- Contact Info -->
    <div class="col-lg-4">
        <x-card>
            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-address-card text-primary me-2"></i>{{ __('Contact Information') }}</h6>
            <div class="d-flex flex-column gap-2" style="font-size: 0.88rem;">
                @if($supplier->phone)
                    <div><i class="fas fa-phone text-muted me-2" style="width: 18px;"></i>{{ $supplier->phone }}</div>
                @endif
                @if($supplier->whatsapp)
                    <div><i class="fab fa-whatsapp text-success me-2" style="width: 18px;"></i>{{ $supplier->whatsapp }}</div>
                @endif
                @if($supplier->email)
                    <div class="text-break"><i class="fas fa-envelope text-muted me-2" style="width: 18px;"></i>{{ $supplier->email }}</div>
                @endif
                @if($supplier->address)
                    <div><i class="fas fa-map-marker-alt text-muted me-2" style="width: 18px;"></i>{{ $supplier->address }}</div>
                @endif
                @if($supplier->city || $supplier->country)
                    <div><i class="fas fa-city text-muted me-2" style="width: 18px;"></i>{{ collect([$supplier->city, $supplier->country])->filter()->implode(', ') }}</div>
                @endif
                @if($supplier->tax_id)
                    <div><i class="fas fa-file-invoice text-muted me-2" style="width: 18px;"></i>{{ __('Tax/VAT') }}: {{ $supplier->tax_id }}</div>
                @endif
                @if(!$supplier->phone && !$supplier->whatsapp && !$supplier->email && !$supplier->address)
                    <span class="text-muted">{{ __('No contact details added.') }}</span>
                @endif
            </div>

            @if($supplier->notes)
                <hr>
                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-sticky-note text-warning me-2"></i>{{ __('Notes') }}</h6>
                <div class="text-muted" style="font-size: 0.85rem; white-space: pre-line;">{{ $supplier->notes }}</div>
            @endif
        </x-card>
    </div>

    <!-- Summary -->
    <div class="col-lg-8">
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Total Purchases') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ format_currency($totalPurchases) }}</div>
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Total Paid') }}</div>
                    <div class="fw-bold text-success fs-5">{{ format_currency($totalPaid) }}</div>
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Outstanding Payable') }}</div>
                    <div class="fw-bold {{ $outstanding > 0 ? 'text-danger' : 'text-dark' }} fs-5">{{ format_currency($outstanding) }}</div>
                </x-card>
            </div>
        </div>

        <!-- Purchase History -->
        <x-card :padding="false">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-history text-info me-2"></i>{{ __('Purchase History') }}</h6>
                @if(shop_has_module('purchases'))
                    <a href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-primary-modern btn-sm">
                        <i class="fas fa-plus me-1"></i> {{ __('New Purchase') }}
                    </a>
                @endif
            </div>
            <x-table>
                <x-slot name="thead">
                    <th class="text-nowrap">{{ __('Purchase #') }}</th>
                    <th class="text-nowrap">{{ __('Date') }}</th>
                    <th class="text-nowrap text-end">{{ __('Total') }}</th>
                    <th class="text-nowrap text-end">{{ __('Paid') }}</th>
                    <th class="text-nowrap text-end">{{ __('Due') }}</th>
                    <th class="text-center text-nowrap">{{ __('Status') }}</th>
                </x-slot>
                @forelse($purchases as $purchase)
                <tr>
                    <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">{{ $purchase->purchase_number }}</a></td>
                    <td class="text-nowrap" style="font-size: 0.82rem;">{{ optional($purchase->purchase_date)->format('d M Y') }}</td>
                    <td class="text-end">{{ format_currency($purchase->grand_total) }}</td>
                    <td class="text-end text-success">{{ format_currency($purchase->amount_paid) }}</td>
                    <td class="text-end {{ $purchase->balance_due > 0 ? 'text-danger' : 'text-muted' }}">{{ format_currency($purchase->balance_due) }}</td>
                    <td class="text-center">
                        @if($purchase->status === 'received')<span class="badge-soft badge-soft-success">{{ __('Received') }}</span>
                        @elseif($purchase->status === 'draft')<span class="badge-soft badge-soft-warning">{{ __('Draft') }}</span>
                        @else<span class="badge-soft badge-soft-danger">{{ __('Cancelled') }}</span>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">{{ __('No purchases yet') }}</td></tr>
                @endforelse
            </x-table>
            @if($purchases->hasPages())
                <div class="card-footer bg-transparent border-top p-3">{{ $purchases->links('pagination::bootstrap-5') }}</div>
            @endif
        </x-card>

        <!-- Payment History -->
        <x-card :padding="false" class="mt-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-money-bill-wave text-success me-2"></i>{{ __('Payment History') }}</h6>
            </div>
            <x-table>
                <x-slot name="thead">
                    <th class="text-nowrap">{{ __('Date') }}</th>
                    <th class="text-nowrap">{{ __('Purchase') }}</th>
                    <th class="text-nowrap text-end">{{ __('Amount') }}</th>
                    <th class="text-nowrap">{{ __('Method') }}</th>
                    <th class="text-nowrap">{{ __('Reference') }}</th>
                    <th class="text-nowrap">{{ __('By') }}</th>
                </x-slot>
                @forelse($payments as $payment)
                <tr>
                    <td class="text-nowrap" style="font-size: 0.82rem;">{{ optional($payment->payment_date)->format('d M Y') }}</td>
                    <td>
                        @if($payment->purchase)
                            <a href="{{ route('purchases.show', $payment->purchase) }}" class="text-decoration-none">{{ $payment->purchase->purchase_number }}</a>
                        @else
                            <span class="text-muted">{{ __('General') }}</span>
                        @endif
                    </td>
                    <td class="text-end fw-bold text-success">{{ format_currency($payment->amount) }}</td>
                    <td><span class="badge-soft badge-soft-info">{{ __(ucfirst($payment->payment_method)) }}</span></td>
                    <td style="font-size: 0.8rem;">{{ $payment->reference_no ?: '---' }}</td>
                    <td style="font-size: 0.82rem;">{{ $payment->creator->name ?? '---' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">{{ __('No payments recorded yet.') }}</td></tr>
                @endforelse
            </x-table>
            @if($payments->hasPages())
                <div class="card-footer bg-transparent border-top p-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
            @endif
        </x-card>
    </div>
</div>
@endsection
