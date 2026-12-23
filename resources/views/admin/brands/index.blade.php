@extends('admin.layouts.app')

@section('title', __('Brands'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0">{{ __('Brands') }}</h2>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('brands.index') }}" method="GET" class="d-flex gap-2 mb-0">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('Search brand...') }}" value="{{ request('search') }}">
            </div>
            <select name="status" class="form-select" style="min-width: 120px;" onchange="this.form.submit()">
                <option value="">{{ __('All Status') }}</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
            </select>
            @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('brands.index') }}" class="btn btn-light border"><i class="fas fa-times"></i></a>
            @endif
        </form>

        <a href="{{ route('brands.create') }}" class="btn btn-primary-modern text-nowrap">
            <i class="fas fa-plus me-2"></i> {{ __('Add Brand') }}
        </a>
    </div>
</div>

<x-card :padding="false">
    <x-table>
        <x-slot name="thead">
            <th style="min-width: 200px;">{{ __('Brand') }}</th>
            <th class="text-center text-nowrap">{{ __('Logo') }}</th>
            <th class="text-center text-nowrap">{{ __('Products') }}</th>
            <th class="text-center text-nowrap">{{ __('Status') }}</th>
            <th class="text-end pe-4 text-nowrap">{{ __('Action') }}</th>
        </x-slot>

        @forelse($brands as $brand)
        <tr class="align-middle">
            <td>
                <div class="fw-semibold text-dark" style="font-size: 0.88rem;">{{ $brand->localized_name }}</div>
                @if($brand->description)
                    <div class="text-muted text-truncate" style="font-size: 0.75rem; max-width: 280px;">{{ Str::limit(tdb($brand->description), 60) }}</div>
                @endif
            </td>
            <td class="text-center">
                @if(!empty($brand->logo) && file_exists(public_path($brand->logo)))
                    <img src="{{ asset($brand->logo) }}" alt="{{ $brand->name }}" class="rounded border" style="width: 36px; height: 36px; object-fit: contain;">
                @else
                    <span class="text-muted small">---</span>
                @endif
            </td>
            <td class="text-center">
                <span class="badge-soft badge-soft-info">{{ $brand->products_count }} {{ __('items') }}</span>
            </td>
            <td class="text-center">
                @if($brand->status)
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
                            <a class="dropdown-item py-2" href="{{ route('brands.edit', $brand) }}">
                                <i class="fas fa-edit me-2 text-info"></i> {{ __('Edit') }}
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('brands.destroy', $brand) }}" method="POST" class="d-inline delete-form">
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
            <td colspan="5" class="text-center py-5 text-muted">
                <i class="fas fa-copyright fa-3x text-muted mb-3 d-block opacity-25"></i>
                <h5 class="text-muted">{{ __('No brands found.') }}</h5>
                <div class="mt-3">
                    <a href="{{ route('brands.create') }}" class="btn btn-primary-modern btn-sm">
                        <i class="fas fa-plus me-1"></i> {{ __('Add Brand') }}
                    </a>
                </div>
            </td>
        </tr>
        @endforelse
    </x-table>

    @if($brands->hasPages())
        <div class="card-footer bg-transparent border-top p-4">
            {{ $brands->links('pagination::bootstrap-5') }}
        </div>
    @endif
</x-card>
@endsection
