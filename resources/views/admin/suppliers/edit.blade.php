@extends('admin.layouts.app')

@section('title', __('Edit Supplier'))

@section('content')
<div class="d-flex align-items-center mb-4">
    <a href="{{ route('suppliers.index') }}" class="btn btn-light btn-sm rounded-circle shadow-sm me-3" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" title="{{ __('Back to Suppliers') }}">
        <i class="fas fa-arrow-left text-muted"></i>
    </a>
    <div>
        <h3 class="fw-bold text-dark mb-0">{{ __('Edit Supplier') }}</h3>
    </div>
</div>

<x-card>
    <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
        @csrf
        @method('PUT')

        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-user text-primary me-2"></i>{{ __('Contact Information') }}</h6>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Supplier Name') }} <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $supplier->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Company Name') }}</label>
                <input type="text" name="company_name" class="form-control @error('company_name') is-invalid @enderror" value="{{ old('company_name', $supplier->company_name) }}">
                @error('company_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Phone Number') }}</label>
                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $supplier->phone) }}">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('WhatsApp Number') }}</label>
                <input type="text" name="whatsapp" class="form-control @error('whatsapp') is-invalid @enderror" value="{{ old('whatsapp', $supplier->whatsapp) }}">
                @error('whatsapp')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Email') }}</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $supplier->email) }}">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Address') }}</label>
                <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2">{{ old('address', $supplier->address) }}</textarea>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('City') }}</label>
                <input type="text" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $supplier->city) }}">
                @error('city')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Country') }}</label>
                <input type="text" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $supplier->country) }}">
                @error('country')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Tax / VAT Number') }}</label>
                <input type="text" name="tax_id" class="form-control @error('tax_id') is-invalid @enderror" value="{{ old('tax_id', $supplier->tax_id) }}">
                @error('tax_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-coins text-success me-2"></i>{{ __('Financial & Notes') }}</h6>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Opening Balance') }}</label>
                <input type="number" step="0.01" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" value="{{ old('opening_balance', $supplier->opening_balance) }}">
                @error('opening_balance')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="text-muted">{{ __('Amount you already owe this supplier.') }}</small>
            </div>

            <div class="col-md-8 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Notes') }}</label>
                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2">{{ old('notes', $supplier->notes) }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="supplierStatus" value="1" {{ old('is_active', $supplier->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="supplierStatus">{{ __('Active') }}</label>
                </div>
            </div>
        </div>

        <div class="text-end border-top pt-3 mt-3">
            <a href="{{ route('suppliers.index') }}" class="btn btn-secondary me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary-modern">
                <i class="fas fa-save me-1"></i> {{ __('Update Supplier') }}
            </button>
        </div>
    </form>
</x-card>
@endsection
