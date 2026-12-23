@extends('admin.layouts.app')

@section('title', __('Edit Shop') . ' - ' . $shop->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">{{ __('Edit Shop') }}: {{ $shop->name }}</h2>
        <p class="text-muted small mb-0">{{ __('Update shop details, branding, invoice prefixes, and active operating status.') }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <form action="{{ route('super_admin.switch_shop', $shop->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary-modern d-flex align-items-center">
                <i class="fas fa-sign-in-alt me-2"></i> {{ __('Enter Shop') }}
            </button>
        </form>
        <a href="{{ route('super_admin.shops.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Shops') }}
        </a>
    </div>
</div>

<form action="{{ route('super_admin.shops.update', $shop->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- 1. Industry / Business Category Selection -->
            <x-card :title="__('1. Business Category & Industry Type')">
                <p class="text-muted small mb-3">
                    {{ __('Select the primary business category for this shop. Recommended modules and workflows will be configured automatically.') }}
                </p>

                <div class="row g-3">
                    @php
                        $selectedType = old('business_type', $shop->business_type ?: 'printing_advertising');
                    @endphp
                    @foreach($businessTypes as $typeKey => $typeInfo)
                        <div class="col-md-6">
                            <label class="business-type-card border rounded-3 p-3 d-flex align-items-start gap-3 h-100 cursor-pointer position-relative shadow-xs transition-all {{ $selectedType === $typeKey ? 'border-primary bg-primary-subtle' : 'bg-white' }}"
                                   for="btype_{{ $typeKey }}" style="cursor: pointer; transition: all 0.2s ease;">
                                <input type="radio" name="business_type" id="btype_{{ $typeKey }}" value="{{ $typeKey }}" 
                                       class="form-check-input mt-1 flex-shrink-0" {{ $selectedType === $typeKey ? 'checked' : '' }}
                                       onchange="onBusinessTypeChange('{{ $typeKey }}')">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="{{ $typeInfo['icon'] }} text-primary"></i>
                                        <strong class="text-dark small">{{ __(app()->getLocale() === 'ar' ? $typeInfo['name_ar'] : $typeInfo['name']) }}</strong>
                                    </div>
                                    <p class="text-muted extra-small mb-0" style="font-size: 0.76rem; line-height: 1.4;">
                                        {{ __($typeInfo['description']) }}
                                    </p>
                                </div>
                            </label>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <!-- 2. Granular Module Permissions & Feature Toggles -->
            <x-card :title="__('2. Modular Permissions & Feature Toggles (Per Shop)')" class="mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="text-muted small mb-0">
                        {{ __('Choose which modules and menus are active for this shop. Unchecked modules will not appear in the shop navigation or dashboard.') }}
                    </p>
                    <button type="button" class="btn btn-sm btn-light border" onclick="resetToIndustryDefaults()">
                        <i class="fas fa-undo me-1 text-primary"></i> {{ __('Reset to Category Defaults') }}
                    </button>
                </div>

                @php
                    $oldModules = old('enabled_modules', is_array($shop->enabled_modules) && count($shop->enabled_modules) > 0 
                        ? $shop->enabled_modules 
                        : \App\Models\Shop::defaultModulesForType($selectedType));
                @endphp

                <div class="row g-3">
                    @foreach($allModules as $modKey => $modInfo)
                        @php
                            $isChecked = in_array($modKey, $oldModules, true);
                        @endphp
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 h-100 bg-white" style="transition: all 0.2s ease;">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input module-checkbox" type="checkbox" name="enabled_modules[]" 
                                           value="{{ $modKey }}" id="mod_{{ $modKey }}" {{ $isChecked ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold text-dark small" for="mod_{{ $modKey }}">
                                        <i class="{{ $modInfo['icon'] }} text-primary me-1"></i>
                                        {{ __(app()->getLocale() === 'ar' ? $modInfo['name_ar'] : $modInfo['name']) }}
                                    </label>
                                </div>
                                <div class="text-muted extra-small ms-4" style="font-size: 0.74rem;">
                                    {{ __('Category:') }} <span class="badge bg-light text-dark border extra-small">{{ ucfirst($modInfo['category']) }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card :title="__('3. Branch Profile & Configuration')" class="mt-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">{{ __('Shop / Branch Name *') }}</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', tdb($shop->name)) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-quote-left text-info me-1"></i>{{ __('Tagline / Slogan (شعار المنشأة اللفظي)') }}
                        </label>
                        <input type="text" name="tagline" class="form-control @error('tagline') is-invalid @enderror" placeholder="{{ __('Your Trusted Business Partner') }}" value="{{ old('tagline', $shop->tagline ?: $shop->setting?->company_tagline) }}">
                        @error('tagline') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">{{ __('Appears on vouchers, tickets, and official invoice headers below shop name.') }}</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('URL Slug') }} *</label>
                        <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $shop->slug) }}" required>
                        @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('Shop Email') }}</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $shop->email) }}">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    @php
                        $parsedPhone = \App\Models\Customer::parsePhone($shop->phone ?? '');
                        $currentCode = old('country_code', $parsedPhone['country_code']);
                        $currentIso = $parsedPhone['iso'];
                        $currentNumber = old('phone', $parsedPhone['number']);
                    @endphp
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('Shop Phone') }}</label>
                        <x-country-phone-picker id="shop_phone" 
                                                name="phone" 
                                                codeName="country_code" 
                                                :value="$currentNumber" 
                                                :defaultCode="$currentCode" 
                                                :defaultIso="$currentIso" 
                                                :required="false" 
                                                placeholder="50 123 4567" 
                                                :error="$errors->first('phone')" />
                        @error('phone') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <small class="text-muted d-block mt-1">{{ __('Select country code and enter phone number without leading 0.') }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-file-contract text-primary me-1"></i>{{ __('CR Number (السجل التجاري)') }}
                        </label>
                        <input type="text" name="cr_number" class="form-control @error('cr_number') is-invalid @enderror" placeholder="1010XXXXXX" value="{{ old('cr_number', $shop->cr_number ?: $shop->setting?->company_cr_no) }}">
                        @error('cr_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">{{ __('Official Commercial Registration Number.') }}</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-id-card-alt text-success me-1"></i>{{ __('License Number (رقم الترخيص التجاري)') }}
                        </label>
                        <input type="text" name="license_number" class="form-control @error('license_number') is-invalid @enderror" placeholder="LIC-XXXXXX" value="{{ old('license_number', $shop->license_number ?: $shop->setting?->company_license_no) }}">
                        @error('license_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">{{ __('Official business or trade license number.') }}</small>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">{{ __('Address') }}</label>
                        <textarea name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', tdb($shop->address)) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">{{ __('City') }}</label>
                        <input type="text" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', tdb($shop->city)) }}">
                        @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">{{ __('Country') }}</label>
                        <input type="text" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $shop->country) }}">
                        @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('Currency Symbol') }} *</label>
                        <input type="text" name="currency_symbol" class="form-control @error('currency_symbol') is-invalid @enderror" value="{{ old('currency_symbol', $shop->currency_symbol) }}" required>
                        @error('currency_symbol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('Quote Prefix') }} *</label>
                        <input type="text" name="quote_prefix" class="form-control @error('quote_prefix') is-invalid @enderror" value="{{ old('quote_prefix', $shop->quote_prefix) }}" required>
                        @error('quote_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">{{ __('Invoice Prefix') }} *</label>
                        <input type="text" name="invoice_prefix" class="form-control @error('invoice_prefix') is-invalid @enderror" value="{{ old('invoice_prefix', $shop->invoice_prefix) }}" required>
                        @error('invoice_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">{{ __('Operating Status') }} *</label>
                        <select name="status" id="editStatusSelect" class="form-select @error('status') is-invalid @enderror" required onchange="toggleStatusFields(this.value)">
                            <option value="active" {{ old('status', $shop->status) === 'active' ? 'selected' : '' }}>{{ __('Active (Allow Full Operations & Login)') }}</option>
                            <option value="inactive" {{ old('status', $shop->status) === 'inactive' ? 'selected' : '' }}>{{ __('Inactive / Payment Hold (Temporary)') }}</option>
                            <option value="suspended" {{ old('status', $shop->status) === 'suspended' ? 'selected' : '' }}>{{ __('Suspended (Blocked Permanently)') }}</option>
                        </select>
                        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">{{ __('Shop Logo') }}</label>
                        <div class="d-flex align-items-center gap-3">
                            @php
                                $editShopLogo = shop_logo_url($shop, $shop->setting);
                            @endphp
                            <div class="bg-white p-2 rounded border d-flex align-items-center justify-content-center" style="width: 70px; height: 70px; min-width: 70px;">
                                <img id="editShopLogoPreview" src="{{ $editShopLogo ?: asset('uploads/logo/crelogics-logo.png') }}" alt="{{ $shop->name }}" class="img-fluid" style="max-height: 54px; max-width: 54px; object-fit: contain;">
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" name="logo" id="editShopLogoInput" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                                <small class="text-muted d-block mt-1">{{ __('Upload a new file to change the shop logo.') }}</small>
                                @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Inactive / Suspended Notice Container -->
                    <div class="col-12" id="editStatusExtraContainer" style="{{ in_array(old('status', $shop->status), ['inactive', 'suspended']) ? '' : 'display:none;' }}">
                        <div class="p-3 rounded-3 bg-light border border-warning-subtle">
                            <h6 class="fw-bold text-dark mb-2">
                                <i class="fas fa-exclamation-circle text-warning me-1"></i> {{ __('Deactivation & Notice Details') }}
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark">{{ __('Reason for Deactivation / Suspension') }}</label>
                                    <input type="text" name="status_reason" class="form-control" placeholder="e.g. Overdue Subscription Payment" value="{{ old('status_reason', $shop->status_reason) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-dark">{{ __('Grace Period (Days)') }}</label>
                                    <input type="number" name="grace_period_days" class="form-control" placeholder="7" value="{{ old('grace_period_days', $shop->grace_period_days ?? 7) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-dark">{{ __('Payment Deadline Date') }}</label>
                                    <input type="date" name="action_deadline" class="form-control" value="{{ old('action_deadline', $shop->action_deadline ? $shop->action_deadline->format('Y-m-d') : '') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-dark">{{ __('Instructions / Note for Shop Owner') }}</label>
                                    <textarea name="status_message" rows="2" class="form-control" placeholder="Explain the next steps or payment method...">{{ old('status_message', $shop->status_message) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">{{ __('Internal Notes') }}</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes', $shop->notes) }}</textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('super_admin.shops.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn btn-primary-modern">
                        <i class="fas fa-save me-1"></i> {{ __('Save Changes') }}
                    </button>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <!-- Current Logo Preview Card -->
            <x-card :title="__('Current Logo')" class="text-center">
                @if($shop->logo)
                    <img src="{{ asset($shop->logo) }}" alt="{{ $shop->name }}" class="img-fluid border rounded p-2 mb-2" style="max-height: 120px;">
                @else
                    <div class="rounded bg-light border d-flex align-items-center justify-content-center mx-auto mb-2 text-muted" style="width: 100px; height: 100px;">
                        <i class="fas fa-image fa-2x opacity-50"></i>
                    </div>
                    <div class="text-muted small">{{ __('No custom logo uploaded yet.') }}</div>
                @endif
            </x-card>

            <!-- Linked Admins Card -->
            <x-card :title="__('Shop Administrators')" class="mt-4">
                <x-slot name="headerActions">
                    <a href="{{ route('super_admin.users.create') }}?shop_id={{ $shop->id }}" class="btn btn-sm btn-link text-decoration-none fw-medium">
                        <i class="fas fa-plus"></i> {{ __('Add') }}
                    </a>
                </x-slot>

                <ul class="list-group list-group-flush">
                    @forelse($shop->admins as $admin)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <div>
                            <div class="fw-bold text-dark">{{ $admin->name }}</div>
                            <span class="small text-muted">{{ $admin->email }}</span>
                        </div>
                        <a href="{{ route('super_admin.users.edit', $admin->id) }}" class="btn btn-sm btn-light rounded-circle shadow-none" title="{{ __('Edit Admin') }}">
                            <i class="fas fa-user-edit text-muted"></i>
                        </a>
                    </li>
                    @empty
                    <li class="list-group-item text-center py-3 text-muted small border-0">
                        {{ __('No admin user assigned.') }}
                    </li>
                    @endforelse
            </x-card>

            <!-- Package & Subscription Card -->
            <x-card :title="__('Package & Subscription')" class="mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge {{ $shop->package ? $shop->package->badgeClass() : 'badge-soft-secondary' }} px-3 py-2">
                        {{ $shop->package ? $shop->package->name : 'No Package' }}
                    </span>
                    @if($shop->isSubscriptionExpired())
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                            Expired
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            {{ $shop->subscriptionDaysRemaining() }} {{ __('days left') }}
                        </span>
                    @endif
                </div>

                <div class="small text-muted mb-3">
                    <div><strong>{{ __('Expires:') }}</strong> {{ $shop->subscription_expires_at ? $shop->subscription_expires_at->format('d M, Y') : 'N/A' }}</div>
                    <div class="mt-1"><strong>{{ __('Payment Mode:') }}</strong> {{ __('Cash By Hand') }}</div>
                    @if($shop->isBusinessAccount())
                        <div class="mt-1"><strong>{{ __('Branches:') }}</strong> {{ $shop->branches->count() + 1 }} / {{ $shop->package->max_shops }} Shops</div>
                    @endif
                </div>

                <button type="button" class="btn btn-outline-primary btn-sm w-100 shadow-none" data-bs-toggle="modal" data-bs-target="#editAssignPkgModal">
                    <i class="fas fa-hand-holding-usd me-1"></i> {{ __('Renew / Change Package (Cash)') }}
                </button>
            </x-card>
        </div>
    </div>
</form>

<!-- Assign / Renew Package Modal for Edit View -->
<div class="modal fade" id="editAssignPkgModal" tabindex="-1" aria-labelledby="editAssignPkgModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('super_admin.subscriptions.assign', $shop->id) }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="editAssignPkgModalLabel">
                        <i class="fas fa-hand-holding-usd text-primary me-2"></i> {{ __('Assign Package (Cash By Hand)') }}
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">{{ __('Select Package *') }}</label>
                        <select name="package_id" id="editPkgSelect" class="form-select" required>
                            @foreach($packages as $p)
                                <option value="{{ $p->id }}" 
                                    data-price="{{ $p->price }}" 
                                    data-days="{{ $p->duration_days }}"
                                    {{ $shop->package_id == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }} — {{ number_format($p->price, 0) }} ({{ $p->duration_days }} Days, {{ $p->max_shops > 1 ? $p->max_shops . ' Shops' : '1 Shop' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark small">{{ __('Duration (Days)') }}</label>
                            <input type="number" name="duration_days" id="editDurationInput" class="form-control" value="{{ $shop->package ? $shop->package->duration_days : 365 }}" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark small">{{ __('Cash Received') }}</label>
                            <input type="number" step="0.01" name="amount_paid" id="editCashInput" class="form-control" value="{{ $shop->package ? $shop->package->price : 500 }}" min="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('Extend From') }}</label>
                        <select name="extend_from" class="form-select">
                            <option value="today">{{ __('Today (Reset Expiry)') }}</option>
                            <option value="current_expiry" selected>{{ __('Current Expiry (Extend)') }}</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('Cash Handover Notes') }}</label>
                        <textarea name="payment_notes" class="form-control" rows="2" placeholder="e.g. Received cash from shop admin."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary-modern px-4">
                        <i class="fas fa-check me-1"></i> {{ __('Save & Activate') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const industryDefaults = @json(collect($businessTypes)->mapWithKeys(function ($item, $key) {
        return [$key => $item['default_modules'] ?? []];
    }));

    function onBusinessTypeChange(typeKey) {
        document.querySelectorAll('.business-type-card').forEach(card => {
            card.classList.remove('border-primary', 'bg-primary-subtle');
            card.classList.add('bg-white');
        });
        const selectedRadio = document.getElementById('btype_' + typeKey);
        if (selectedRadio) {
            const parentCard = selectedRadio.closest('.business-type-card');
            if (parentCard) {
                parentCard.classList.remove('bg-white');
                parentCard.classList.add('border-primary', 'bg-primary-subtle');
            }
        }
        applyModuleDefaults(typeKey);
    }

    function applyModuleDefaults(typeKey) {
        const allowed = industryDefaults[typeKey] || industryDefaults.printing_advertising;
        document.querySelectorAll('.module-checkbox').forEach(cb => {
            cb.checked = allowed.includes(cb.value);
        });
    }

    function resetToIndustryDefaults() {
        const checkedType = document.querySelector('input[name="business_type"]:checked');
        if (checkedType) {
            applyModuleDefaults(checkedType.value);
        }
    }

    function toggleStatusFields(val) {
        const container = document.getElementById('editStatusExtraContainer');
        if (val === 'inactive' || val === 'suspended') {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    }

    document.getElementById('editShopLogoInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                const img = document.getElementById('editShopLogoPreview');
                if (img) {
                    img.src = evt.target.result;
                }
            };
            reader.readAsDataURL(file);
        }
    });

    const editPkgSelect = document.getElementById('editPkgSelect');
    editPkgSelect?.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (opt) {
            document.getElementById('editDurationInput').value = opt.getAttribute('data-days') || 365;
            document.getElementById('editCashInput').value = opt.getAttribute('data-price') || 0;
        }
    });
</script>
@endpush
