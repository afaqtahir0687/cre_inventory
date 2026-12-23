@extends('admin.layouts.app')

@section('title', $purchase->purchase_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <a href="{{ route('purchases.index') }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
            <i class="fas fa-arrow-left text-muted"></i>
        </a>
        <div>
            <h3 class="fw-bold text-dark mb-0">{{ $purchase->purchase_number }}</h3>
            <div class="text-muted" style="font-size: 0.82rem;">
                {{ optional($purchase->purchase_date)->format('d M Y') }}
                @if($purchase->supplier_invoice_no) · {{ __('Ref') }}: {{ $purchase->supplier_invoice_no }} @endif
            </div>
        </div>
        <span class="ms-3">
            @if($purchase->status === 'received')
                <span class="badge-soft badge-soft-success">{{ __('Received') }}</span>
            @elseif($purchase->status === 'draft')
                <span class="badge-soft badge-soft-warning">{{ __('Draft') }}</span>
            @else
                <span class="badge-soft badge-soft-danger">{{ __('Cancelled') }}</span>
            @endif
        </span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('purchases.print', $purchase) }}" target="_blank" class="btn btn-light border">
            <i class="fas fa-print me-2"></i> {{ __('Print') }}
        </a>
        @if(!$purchase->isCancelled())
            @if($purchase->isDraft())
                <form action="{{ route('purchases.receive', $purchase) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success"><i class="fas fa-box-open me-2"></i>{{ __('Mark as Received') }}</button>
                </form>
            @endif
            <a href="{{ route('purchases.edit', $purchase) }}" class="btn btn-primary-modern"><i class="fas fa-edit me-2"></i>{{ __('Edit') }}</a>
            @if($purchase->balance_due > 0)
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="fas fa-money-bill-wave me-2"></i>{{ __('Record Payment') }}</button>
            @endif
            <form action="{{ route('purchases.cancel', $purchase) }}" method="POST" class="d-inline delete-form">
                @csrf
                <button type="submit" class="btn btn-outline-danger"><i class="fas fa-ban me-2"></i>{{ __('Cancel') }}</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Items -->
        <x-card :padding="false">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-boxes text-success me-2"></i>{{ __('Items') }}</h6></div>
            <x-table>
                <x-slot name="thead">
                    <th>{{ __('Product / Description') }}</th>
                    <th class="text-center">{{ __('Qty') }}</th>
                    <th class="text-center">{{ __('Unit Cost') }}</th>
                    <th class="text-center">{{ __('Discount') }}</th>
                    <th class="text-center">{{ __('Tax') }}</th>
                    <th class="text-end">{{ __('Total') }}</th>
                </x-slot>
                @foreach($purchase->items as $item)
                <tr>
                    <td>
                        <div class="fw-semibold" style="font-size: 0.85rem;">{{ $item->product->name ?? $item->description }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $item->description }}</div>
                    </td>
                    <td class="text-center">{{ rtrim(rtrim(number_format((float)$item->quantity, 2), '0'), '.') }}</td>
                    <td class="text-center">{{ format_currency($item->unit_cost) }}</td>
                    <td class="text-center">{{ format_currency($item->discount) }}</td>
                    <td class="text-center">{{ $item->tax_percentage }}%</td>
                    <td class="text-end fw-bold">{{ format_currency($item->total) }}</td>
                </tr>
                @endforeach
            </x-table>
            <div class="card-footer bg-transparent">
                <div class="row justify-content-end">
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Subtotal') }}</span><span>{{ format_currency($purchase->subtotal) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Discount') }}</span><span>-{{ format_currency($purchase->total_discount) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Tax') }}</span><span>{{ format_currency($purchase->total_tax) }}</span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Additional Charges') }}</span><span>{{ format_currency($purchase->additional_charges) }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5"><span>{{ __('Grand Total') }}</span><span>{{ format_currency($purchase->grand_total) }}</span></div>
                    </div>
                </div>
            </div>
        </x-card>

        <!-- Stock Movements -->
        @if($movements->isNotEmpty())
        <x-card :padding="false" class="mt-4">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-exchange-alt text-info me-2"></i>{{ __('Stock Movements') }}</h6></div>
            <x-table>
                <x-slot name="thead">
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Product') }}</th>
                    <th class="text-center">{{ __('Qty') }}</th>
                    <th class="text-center">{{ __('Balance') }}</th>
                    <th>{{ __('Note') }}</th>
                </x-slot>
                @foreach($movements as $m)
                <tr>
                    <td style="font-size: 0.82rem;">{{ $m->created_at?->format('d M Y h:i A') }}</td>
                    <td>{{ $m->product->name ?? '---' }}</td>
                    <td class="text-center fw-bold {{ $m->qty_change >= 0 ? 'text-success' : 'text-danger' }}">{{ $m->qty_change >= 0 ? '+' : '' }}{{ $m->qty_change }}</td>
                    <td class="text-center">{{ $m->balance_after }}</td>
                    <td class="text-muted" style="font-size: 0.78rem;">{{ $m->note }}</td>
                </tr>
                @endforeach
            </x-table>
        </x-card>
        @endif
    </div>

    <div class="col-lg-4">
        <!-- Supplier -->
        <x-card>
            <h6 class="fw-bold text-dark mb-3"><i class="fas fa-truck text-primary me-2"></i>{{ __('Supplier') }}</h6>
            <div class="fw-semibold">{{ $purchase->supplier->localized_name ?? '---' }}</div>
            @if($purchase->supplier)
                <div class="text-muted" style="font-size: 0.82rem;">
                    @if($purchase->supplier->company_name){{ $purchase->supplier->company_name }}<br>@endif
                    @if($purchase->supplier->phone)<i class="fas fa-phone me-1"></i>{{ $purchase->supplier->phone }}<br>@endif
                    @if($purchase->supplier->city){{ $purchase->supplier->city }}@endif
                </div>
                <a href="{{ route('suppliers.show', $purchase->supplier) }}" class="btn btn-light btn-sm mt-2">{{ __('View Profile') }}</a>
            @endif
            @if($purchase->notes)
                <hr>
                <div class="text-muted" style="font-size: 0.82rem; white-space: pre-line;">{{ $purchase->notes }}</div>
            @endif
            <hr>
            <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Created By') }}</span><span>{{ $purchase->creator->name ?? '---' }}</span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">{{ __('Payment Status') }}</span>
                @if($purchase->payment_status === 'paid')<span class="badge-soft badge-soft-success">{{ __('Paid') }}</span>
                @elseif($purchase->payment_status === 'partial')<span class="badge-soft badge-soft-info">{{ __('Partial') }}</span>
                @else<span class="badge-soft badge-soft-secondary">{{ __('Unpaid') }}</span>@endif
            </div>
            <div class="d-flex justify-content-between mt-1"><span class="text-muted">{{ __('Amount Paid') }}</span><span class="text-success fw-bold">{{ format_currency($purchase->amount_paid) }}</span></div>
            <div class="d-flex justify-content-between mt-1"><span class="text-muted">{{ __('Balance Due') }}</span><span class="{{ $purchase->balance_due > 0 ? 'text-danger fw-bold' : '' }}">{{ format_currency($purchase->balance_due) }}</span></div>
        </x-card>

        <!-- Payments -->
        <x-card :padding="false" class="mt-4">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-money-bill-wave text-success me-2"></i>{{ __('Payments') }}</h6></div>
            <div class="p-3">
                @forelse($purchase->payments as $payment)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <div class="fw-bold">{{ format_currency($payment->amount) }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            {{ optional($payment->payment_date)->format('d M Y') }} · {{ __($payment->payment_method) }}
                            @if($payment->reference_no) · {{ $payment->reference_no }} @endif
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm rounded-circle" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v text-muted"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><button class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editPayment{{ $payment->id }}"><i class="fas fa-edit me-2 text-info"></i>{{ __('Edit') }}</button></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('supplier_payments.destroy', $payment) }}" method="POST" class="d-inline delete-form">
                                    @csrf @method('DELETE')
                                    <button class="dropdown-item py-2 text-danger"><i class="fas fa-trash-alt me-2"></i>{{ __('Delete') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Edit payment modal -->
                <div class="modal fade" id="editPayment{{ $payment->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('supplier_payments.update', $payment) }}" method="POST">
                            @csrf @method('PUT')
                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                <div class="modal-header border-0 pb-0 pt-4 px-4">
                                    <h5 class="modal-title fw-bold">{{ __('Edit Payment') }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ __('Payment Date') }}</label>
                                        <input type="date" name="payment_date" class="form-control" value="{{ optional($payment->payment_date)->format('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ __('Amount') }}</label>
                                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $payment->amount }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ __('Payment Method') }}</label>
                                        <select name="payment_method" class="form-select">
                                            @foreach(\App\Models\SupplierPayment::METHODS as $m)
                                                <option value="{{ $m }}" {{ $payment->payment_method === $m ? 'selected' : '' }}>{{ __(ucfirst($m)) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ __('Reference No') }}</label>
                                        <input type="text" name="reference_no" class="form-control" value="{{ $payment->reference_no }}">
                                    </div>
                                    <div>
                                        <label class="form-label fw-semibold">{{ __('Note') }}</label>
                                        <textarea name="note" class="form-control" rows="2">{{ $payment->note }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 p-4 pt-0">
                                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                    <button type="submit" class="btn btn-primary-modern px-4">{{ __('Update') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-receipt fa-2x mb-2 d-block opacity-25"></i>
                    <small>{{ __('No payments recorded yet.') }}</small>
                </div>
                @endforelse
            </div>
        </x-card>
    </div>
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('purchases.payments.store', $purchase) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold">{{ __('Record Supplier Payment') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 text-center p-3 bg-light rounded-3">
                        <span class="text-muted d-block small mb-1">{{ __('Outstanding Balance') }}</span>
                        <h3 class="fw-bold text-danger mb-0">{{ format_currency($purchase->balance_due) }}</h3>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Payment Date') }} <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Amount') }} <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="{{ $purchase->balance_due }}" name="amount" class="form-control" value="{{ $purchase->balance_due }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Payment Method') }} <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">{{ __('Cash') }}</option>
                            <option value="bank">{{ __('Bank Transfer') }}</option>
                            <option value="card">{{ __('Card') }}</option>
                            <option value="cheque">{{ __('Cheque') }}</option>
                            <option value="other">{{ __('Other') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Reference No') }}</label>
                        <input type="text" name="reference_no" class="form-control">
                    </div>
                    <div>
                        <label class="form-label fw-semibold">{{ __('Note') }}</label>
                        <textarea name="note" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary-modern px-4">{{ __('Confirm Payment') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
