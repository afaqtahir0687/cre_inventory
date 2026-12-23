@extends('admin.layouts.app')

@section('title', __('New Purchase'))

@section('content')
<div class="d-flex align-items-center mb-4">
    <a href="{{ route('purchases.index') }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;">
        <i class="fas fa-arrow-left text-muted"></i>
    </a>
    <div>
        <h3 class="fw-bold text-dark mb-0">{{ __('New Purchase') }}</h3>
    </div>
</div>

@include('admin.purchases._form')
@endsection
