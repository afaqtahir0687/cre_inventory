@extends('admin.layouts.app')

@section('title', __('Sales Return') . ' ' . $return->return_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-rotate-left text-danger me-2"></i>{{ __('Sales Return') }}: {{ $return->return_number }}</h2>
    <div class="d-flex gap-2">
        @if($return->isActive())
        <form method="POST" action="{{ route('sales_returns.cancel', $return) }}" onsubmit="return confirm('{{ __('Cancel this return? Invoice balance will be restored.') }}')">
            @csrf
            <button class="btn btn-outline-danger"><i class="fas fa-ban me-2"></i>{{ __('Cancel Return') }}</button>
        </form>
        @endif
        <a href="{{ route('sales_returns.index') }}" class="btn btn-light border"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <x-card :padding="false">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">{{ __('Return Items') }}</h6>
                <span class="badge-soft badge-soft-{{ $return->isActive() ? 'success' : 'danger' }}">{{ __(ucfirst($return->status)) }}</span>
            </div>
            <x-table>
                <x-slot name="thead">
                    <th>{{ __('Product') }}</th><th class="text-center">{{ __('Qty') }}</th>
                    <th class="text-center">{{ __('Restock') }}</th>
                    <th class="text-center">{{ __('Unit Price') }}</th><th class="text-end">{{ __('Total') }}</th>
                </x-slot>
                @foreach($return->items as $item)
                <tr>
                    <td class="fw-semibold" style="font-size:0.85rem;">{{ $item->product->name ?? $item->product_id }}</td>
                    <td class="text-center">{{ rtrim(rtrim(number_format((float)$item->quantity,2),'0'),'.') }}</td>
                    <td class="text-center">{!! $item->restock ? '<span class="badge-soft badge-soft-success">Yes</span>' : '<span class="badge-soft badge-soft-secondary">No</span>' !!}</td>
                    <td class="text-center">{{ format_currency($item->unit_price) }}</td>
                    <td class="text-end fw-semibold">{{ format_currency($item->total) }}</td>
                </tr>
                @endforeach
                <tr class="table-light">
                    <td colspan="4" class="text-end fw-bold">{{ __('Return Total') }}</td>
                    <td class="text-end fw-bold fs-6">{{ format_currency($return->grand_total) }}</td>
                </tr>
            </x-table>
        </x-card>

        @if($return->reason || $return->notes)
        <x-card class="mt-4">
            @if($return->reason)<div class="mb-2"><strong>{{ __('Reason') }}:</strong> {{ $return->reason }}</div>@endif
            @if($return->notes)<div><strong>{{ __('Notes') }}:</strong> {{ $return->notes }}</div>@endif
        </x-card>
        @endif
    </div>

    <div class="col-lg-4">
        <x-card>
            <h6 class="fw-bold text-dark mb-3">{{ __('Details') }}</h6>
            <table class="table table-sm table-borderless mb-0" style="font-size:0.88rem;">
                <tr><td class="text-muted">{{ __('Invoice') }}</td><td class="text-end">@if($return->invoice)<a href="{{ route('invoices.show', $return->invoice) }}" class="fw-semibold text-decoration-none">{{ $return->invoice->invoice_number }}</a>@else<span class="text-muted">---</span>@endif</td></tr>
                <tr><td class="text-muted">{{ __('Customer') }}</td><td class="text-end fw-semibold">{{ $return->customer->name ?? '---' }}</td></tr>
                <tr><td class="text-muted">{{ __('Return Date') }}</td><td class="text-end">{{ $return->return_date->format('d M Y') }}</td></tr>
                <tr><td class="text-muted">{{ __('Created By') }}</td><td class="text-end">{{ $return->creator->name ?? '---' }}</td></tr>
                <tr><td class="text-muted">{{ __('Refund Status') }}</td><td class="text-end"><span class="badge-soft badge-soft-{{ $return->refund_status === 'refunded' ? 'success' : 'warning' }}">{{ __(ucfirst($return->refund_status)) }}</span></td></tr>
            </table>
            @if($return->invoice)
            <hr>
            <table class="table table-sm table-borderless mb-0" style="font-size:0.85rem;">
                <tr><td class="text-muted">{{ __('Invoice Total') }}</td><td class="text-end">{{ format_currency($return->invoice->grand_total) }}</td></tr>
                <tr><td class="text-muted">{{ __('Amount Paid') }}</td><td class="text-end">{{ format_currency($return->invoice->amount_paid) }}</td></tr>
                <tr><td class="text-muted">{{ __('Returned') }}</td><td class="text-end">{{ format_currency($return->invoice->returned_amount ?? 0) }}</td></tr>
                <tr><td class="fw-bold">{{ __('Balance Due') }}</td><td class="text-end fw-bold text-danger">{{ format_currency($return->invoice->balance_due) }}</td></tr>
            </table>
            @endif
            <hr>
            <div class="text-muted" style="font-size:0.78rem;">{{ __('Returned value reduces the invoice balance due. Payments are not modified.') }}</div>
        </x-card>
    </div>
</div>
@endsection
