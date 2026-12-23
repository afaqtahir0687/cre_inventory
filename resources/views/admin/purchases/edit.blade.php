@extends('admin.layouts.app')

@section('title', __('Edit Purchase'))

@section('content')
<div class="d-flex align-items-center mb-4">
    <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
        <i class="fas fa-arrow-left text-muted"></i>
    </a>
    <div>
        <h3 class="fw-bold text-dark mb-0">{{ __('Edit Purchase') }} — {{ $purchase->purchase_number }}</h3>
        @if($purchase->isReceived())
            <div class="text-warning small"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('This purchase is received — saving will reverse and re-apply stock movements.') }}</div>
        @endif
    </div>
</div>

@include('admin.purchases._form')
@endsection
