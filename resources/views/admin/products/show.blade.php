@extends('admin.layouts.app')

@section('title', $product->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
        <a href="{{ route('products.index') }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
            <i class="fas fa-arrow-left text-muted"></i>
        </a>
        <div>
            <h3 class="fw-bold text-dark mb-0">{{ tdb($product->name) }}</h3>
            <div class="text-muted" style="font-size: 0.82rem;">SKU: <span class="font-monospace">{{ $product->sku }}</span></div>
        </div>
    </div>
    <div class="d-flex gap-2">
        @if($product->type == 'product')
            <a href="{{ route('products.adjust_stock', $product) }}" class="btn btn-warning">
                <i class="fas fa-sliders-h me-2"></i> {{ __('Adjust Stock') }}
            </a>
        @endif
        <a href="{{ route('products.edit', $product) }}" class="btn btn-primary-modern">
            <i class="fas fa-edit me-2"></i> {{ __('Edit') }}
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Product Info -->
    <div class="col-lg-4">
        <x-card>
            <div class="text-center mb-3">
                @if(!empty($product->image) && file_exists(public_path($product->image)))
                    <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="rounded-3 border" style="max-width: 180px; max-height: 180px; object-fit: contain;">
                @else
                    <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center text-muted mx-auto" style="width: 120px; height: 120px;">
                        <i class="fas fa-box fa-3x opacity-25"></i>
                    </div>
                @endif
            </div>

            <div class="d-flex flex-column gap-2" style="font-size: 0.88rem;">
                @if($product->brand)
                    <div><i class="fas fa-copyright text-muted me-2" style="width: 18px;"></i>{{ $product->brand->localized_name }}</div>
                @endif
                @if($product->barcode)
                    <div><i class="fas fa-barcode text-muted me-2" style="width: 18px;"></i><span class="font-monospace">{{ $product->barcode }}</span></div>
                @endif
                @if($product->category)
                    <div><i class="fas fa-tag text-muted me-2" style="width: 18px;"></i>{{ $product->category->localized_name }}</div>
                @endif
                @if($product->unit)
                    <div><i class="fas fa-balance-scale text-muted me-2" style="width: 18px;"></i>{{ $product->unit->localized_name }}</div>
                @endif
                <div><i class="fas fa-tag text-muted me-2" style="width: 18px;"></i>
                    @if($product->type == 'product')
                        <span class="badge-soft badge-soft-info">{{ __('Physical Product') }}</span>
                    @else
                        <span class="badge-soft badge-soft-secondary">{{ __('Service') }}</span>
                    @endif
                </div>
            </div>

            @if($product->description)
                <hr>
                <div class="text-muted" style="font-size: 0.85rem; white-space: pre-line;">{{ tdb($product->description) }}</div>
            @endif
        </x-card>
    </div>

    <!-- Stock & Pricing -->
    <div class="col-lg-8">
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Current Stock') }}</div>
                    <div class="fw-bold {{ $product->stock <= 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-dark') }} fs-4">
                        {{ (int) $product->stock }}
                        @if($product->unit) <small class="text-muted fw-normal">{{ $product->unit->localized_name }}</small> @endif
                    </div>
                    @if($product->stock <= 0)
                        <span class="badge-soft badge-soft-danger">{{ __('Out of Stock') }}</span>
                    @elseif($product->isLowStock())
                        <span class="badge-soft badge-soft-warning">{{ __('Low Stock') }}</span>
                    @else
                        <span class="badge-soft badge-soft-success">{{ __('In Stock') }}</span>
                    @endif
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Purchase Price') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ format_currency($product->purchase_price ?? 0) }}</div>
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Sale Price') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ format_currency($product->sale_price ?? $product->price) }}</div>
                    @if($product->tax_percentage)
                        <div class="text-muted" style="font-size: 0.75rem;">+ {{ $product->tax_percentage }}% {{ __('VAT') }}</div>
                    @endif
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Stock Value (Cost)') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ format_currency(($product->stock ?? 0) * ($product->purchase_price ?? 0)) }}</div>
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Reorder Level') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ $product->reorder_level !== null ? (int) $product->reorder_level : '---' }}</div>
                </x-card>
            </div>
            <div class="col-md-4">
                <x-card>
                    <div class="text-muted" style="font-size: 0.8rem;">{{ __('Initial Stock') }}</div>
                    <div class="fw-bold text-dark fs-5">{{ (int) ($product->initial_stock ?? 0) }}</div>
                </x-card>
            </div>
        </div>

        <!-- Stock Movement History -->
        <x-card :padding="false">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-exchange-alt text-info me-2"></i>{{ __('Stock Movement History') }}</h6>
            </div>
            <x-table>
                <x-slot name="thead">
                    <th class="text-nowrap">{{ __('Date') }}</th>
                    <th class="text-nowrap">{{ __('Type') }}</th>
                    <th class="text-center text-nowrap">{{ __('Qty Change') }}</th>
                    <th class="text-center text-nowrap">{{ __('Balance After') }}</th>
                    <th class="text-nowrap">{{ __('Note / Reference') }}</th>
                    <th class="text-nowrap">{{ __('By') }}</th>
                </x-slot>

                @forelse($movements as $movement)
                @php
                    $typeLabels = [
                        'opening_stock' => ['Opening Stock', 'badge-soft-primary'],
                        'purchase_in' => ['Purchase', 'badge-soft-success'],
                        'sale_out' => ['Sale', 'badge-soft-danger'],
                        'purchase_return_out' => ['Purchase Return', 'badge-soft-warning'],
                        'sales_return_in' => ['Sales Return', 'badge-soft-info'],
                        'adjustment_in' => ['Adjustment In', 'badge-soft-secondary'],
                        'adjustment_out' => ['Adjustment Out', 'badge-soft-secondary'],
                    ];
                    [$typeLabel, $typeClass] = $typeLabels[$movement->movement_type] ?? [$movement->movement_type, 'badge-soft-secondary'];
                @endphp
                <tr class="align-middle">
                    <td class="text-nowrap" style="font-size: 0.82rem;">{{ $movement->created_at?->format('d M Y, h:i A') }}</td>
                    <td><span class="badge-soft {{ $typeClass }}">{{ __($typeLabel) }}</span></td>
                    <td class="text-center fw-bold {{ $movement->qty_change >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $movement->qty_change >= 0 ? '+' : '' }}{{ $movement->qty_change }}
                    </td>
                    <td class="text-center fw-semibold">{{ $movement->balance_after }}</td>
                    <td style="font-size: 0.82rem;">
                        @if($movement->note)
                            <div>{{ $movement->note }}</div>
                        @endif
                        @if($movement->reference_type)
                            <div class="text-muted" style="font-size: 0.72rem;">{{ class_basename($movement->reference_type) }} #{{ $movement->reference_id }}</div>
                        @endif
                    </td>
                    <td class="text-nowrap" style="font-size: 0.82rem;">{{ $movement->user->name ?? '---' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="fas fa-history fa-3x mb-3 d-block opacity-25"></i>
                        <h6 class="text-muted">{{ __('No stock movements recorded yet.') }}</h6>
                    </td>
                </tr>
                @endforelse
            </x-table>
            @if($movements->hasPages())
                <div class="card-footer bg-transparent border-top p-4">
                    {{ $movements->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
