@extends('admin.layouts.app')

@section('title', __('Suppliers'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0">{{ __('Suppliers') }}</h2>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('suppliers.index') }}" method="GET" class="d-flex gap-2 mb-0">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('Search suppliers...') }}" value="{{ request('search') }}">
            </div>
            <select name="status" class="form-select" style="min-width: 120px;" onchange="this.form.submit()">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>
            @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('suppliers.index') }}" class="btn btn-light border"><i class="fas fa-times"></i></a>
            @endif
        </form>

        <a href="{{ route('suppliers.create') }}" class="btn btn-primary-modern text-nowrap">
            <i class="fas fa-plus me-2"></i> {{ __('Add Supplier') }}
        </a>
    </div>
</div>

<x-card :padding="false">
    <x-table>
        <x-slot name="thead">
            <th style="min-width: 200px;">{{ __('Supplier') }}</th>
            <th class="text-nowrap">{{ __('Contact') }}</th>
            <th class="text-nowrap">{{ __('City / Country') }}</th>
            <th class="text-nowrap text-end">{{ __('Payable Balance') }}</th>
            <th class="text-center text-nowrap">{{ __('Status') }}</th>
            <th class="text-end pe-4 text-nowrap">{{ __('Action') }}</th>
        </x-slot>

        @forelse($suppliers as $supplier)
        <tr class="align-middle">
            <td>
                <a href="{{ route('suppliers.show', $supplier) }}" class="text-decoration-none">
                    <div class="fw-semibold text-dark" style="font-size: 0.88rem;">{{ $supplier->localized_name }}</div>
                    @if($supplier->company_name)
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $supplier->company_name }}</div>
                    @endif
                </a>
            </td>
            <td class="text-nowrap">
                @if($supplier->phone)
                    <div class="text-dark" style="font-size: 0.82rem;"><i class="fas fa-phone me-1 text-muted"></i>{{ $supplier->phone }}</div>
                @endif
                @if($supplier->whatsapp)
                    <div class="text-muted" style="font-size: 0.78rem;"><i class="fab fa-whatsapp me-1 text-success"></i>{{ $supplier->whatsapp }}</div>
                @endif
                @if($supplier->email)
                    <div class="text-muted text-truncate" style="font-size: 0.78rem; max-width: 200px;"><i class="fas fa-envelope me-1"></i>{{ $supplier->email }}</div>
                @endif
                @if(!$supplier->phone && !$supplier->whatsapp && !$supplier->email)
                    <span class="text-muted small">---</span>
                @endif
            </td>
            <td class="text-nowrap" style="font-size: 0.82rem;">
                @if($supplier->city || $supplier->country)
                    {{ collect([$supplier->city, $supplier->country])->filter()->implode(', ') }}
                @else
                    <span class="text-muted small">---</span>
                @endif
            </td>
            <td class="text-end text-nowrap fw-bold {{ $supplier->payable_balance > 0 ? 'text-danger' : 'text-dark' }}" style="font-size: 0.88rem;">
                {{ format_currency($supplier->payable_balance) }}
            </td>
            <td class="text-center">
                @if($supplier->is_active)
                    <span class="badge-soft badge-soft-success">{{ __('Active') }}</span>
                @else
                    <span class="badge-soft badge-soft-secondary">{{ __('Inactive') }}</span>
                @endif
            </td>
            <td class="text-end pe-4">
                <div class="dropdown">
                    <button class="btn btn-light btn-sm rounded-circle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-ellipsis-v text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('suppliers.show', $supplier) }}">
                                <i class="fas fa-eye me-2 text-secondary"></i> {{ __('View Profile') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('suppliers.edit', $supplier) }}">
                                <i class="fas fa-edit me-2 text-info"></i> {{ __('Edit') }}
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="d-inline delete-form">
                                @csrf @method('DELETE')
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="fas fa-trash-alt me-2"></i> {{ __('Delete') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="text-center py-5 text-muted">
                <i class="fas fa-truck-loading fa-3x text-muted mb-3 d-block opacity-25"></i>
                <h5 class="text-muted">{{ __('No suppliers found.') }}</h5>
                <div class="mt-3">
                    <a href="{{ route('suppliers.create') }}" class="btn btn-primary-modern btn-sm">
                        <i class="fas fa-plus me-1"></i> {{ __('Add Supplier') }}
                    </a>
                </div>
            </td>
        </tr>
        @endforelse
    </x-table>

    @if($suppliers->hasPages())
        <div class="card-footer bg-transparent border-top p-4">
            {{ $suppliers->links('pagination::bootstrap-5') }}
        </div>
    @endif
</x-card>
@endsection
