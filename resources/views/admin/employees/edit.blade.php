@extends('admin.layouts.app')

@section('title', __('Edit Employee'))

@section('content')
<div class="card">
    <div class="card-header bg-white">
        <h5>{{ __('Edit Employee') }}</h5>
    </div>
    <div class="card-body">
        <form action="{{ route('employees.update', $employee) }}" method="POST" id="employee-form" novalidate>
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">{{ __('Name') }} *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', tdb($employee->name)) }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">{{ __('Phone / WhatsApp') }}</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone ?: ($employee->user->phone ?? '')) }}" placeholder="{{ __('e.g. +966 50 123 4567') }}" dir="ltr">
                    <small class="text-muted">{{ __('Printed on tickets & vouchers booked by this agent') }}</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">{{ __('Designation *') }}</label>
                    <input type="text" name="designation" class="form-control" value="{{ old('designation', tdb($employee->designation)) }}" required list="designationsList" placeholder="{{ __('e.g. Supervisor, Operator, Accountant') }}">
                    <datalist id="designationsList">
                        <option value="Supervisor">
                        <option value="Supervisor / مشرف">
                        <option value="Operator">
                        <option value="Operator / مشغل">
                        <option value="Sales Agent">
                        <option value="Accountant">
                        <option value="Employee">
                    </datalist>
                    <small class="text-muted"><i class="fas fa-shield-alt text-primary me-1"></i>{{ __('Note: Designation "Supervisor" grants staff management permissions.') }}</small>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Username') }} *</label>
                    <input type="text" name="username" class="form-control" value="{{ old('username', $employee->user->username ?? '') }}" required>
                    <small class="text-muted">{{ __('This will be used for login') }}</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">{{ __('Password') }}</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control" placeholder="{{ __('Leave blank to keep current') }}">
                        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <small class="text-muted">{{ __('Leave blank to keep current password') }}</small>
                </div>
            </div>

            <!-- Salary Configuration -->
            <div class="card bg-light mb-3">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>{{ __('Salary Configuration') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Salary Type') }}</label>
                            <select name="salary_type" class="form-select">
                                <option value="monthly" {{ $employee->salary_type === 'monthly' ? 'selected' : '' }}>{{ __('Monthly Fixed') }}</option>
                                <option value="hourly" {{ $employee->salary_type === 'hourly' ? 'selected' : '' }}>{{ __('Hourly Rate') }}</option>
                                <option value="commission" {{ $employee->salary_type === 'commission' ? 'selected' : '' }}>{{ __('Commission Based') }}</option>
                                <option value="fixed" {{ $employee->salary_type === 'fixed' ? 'selected' : '' }}>{{ __('Fixed Amount') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Monthly Salary') }}</label>
                            <input type="number" step="0.01" name="monthly_salary" class="form-control" value="{{ $employee->monthly_salary ?? '' }}" placeholder="0.00">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Hourly Rate') }}</label>
                            <input type="number" step="0.01" name="hourly_rate" class="form-control" value="{{ $employee->hourly_rate ?? '' }}" placeholder="0.00">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Commission Rate (%)') }}</label>
                            <input type="number" step="0.01" name="commission_rate" class="form-control" value="{{ $employee->commission_rate ?? '' }}" placeholder="0.00">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Joining Date') }}</label>
                            <input type="date" name="joining_date" class="form-control" value="{{ $employee->joining_date ? (is_string($employee->joining_date) ? $employee->joining_date : $employee->joining_date->format('Y-m-d')) : '' }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">{{ __('Salary Status') }}</label>
                            <select name="salary_status" class="form-select">
                                <option value="active" {{ $employee->salary_status === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                                <option value="inactive" {{ $employee->salary_status === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                                <option value="on_hold" {{ $employee->salary_status === 'on_hold' ? 'selected' : '' }}>{{ __('On Hold') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <script>
                function togglePassword() {
                    const passwordInput = document.getElementById('password');
                    const eyeIcon = document.getElementById('eyeIcon');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                    }
                }
            </script>
            
            <style>
                /* Premium Permissions Matrix Styles */
                .perm-matrix-wrapper {
                    border: 1px solid #cbd5e1;
                    border-radius: 12px;
                    background: #ffffff;
                    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
                    overflow: hidden;
                    margin-top: 1.5rem;
                    margin-bottom: 1.5rem;
                }
                .perm-matrix-header {
                    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
                    color: #ffffff;
                    padding: 16px 20px;
                }
                .perm-item-card {
                    border: 1.5px solid #e2e8f0;
                    border-radius: 10px;
                    background: #ffffff;
                    padding: 14px 16px;
                    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
                    cursor: pointer;
                    position: relative;
                    display: flex;
                    align-items: flex-start;
                    gap: 14px;
                    user-select: none;
                    height: 100%;
                }
                .perm-item-card:hover {
                    border-color: #93c5fd;
                    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
                    transform: translateY(-2px);
                }
                .perm-item-card.is-active {
                    border-color: #2563eb;
                    background: #f0f7ff;
                    box-shadow: 0 4px 16px rgba(37, 99, 235, 0.12);
                }
                .perm-icon-box {
                    width: 42px;
                    height: 42px;
                    border-radius: 10px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                    font-size: 1.15rem;
                    background: #f1f5f9;
                    color: #475569;
                    transition: all 0.2s ease;
                }
                .perm-item-card.is-active .perm-icon-box {
                    background: #dbeafe;
                    color: #1d4ed8;
                    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.2);
                }
                .perm-switch-box {
                    flex-shrink: 0;
                    margin-top: 2px;
                }
                .perm-switch-box .form-check-input {
                    cursor: pointer;
                    width: 2.5em;
                    height: 1.35em;
                }
                .perm-switch-box .form-check-input:checked {
                    background-color: #2563eb;
                    border-color: #2563eb;
                }
                .perm-category-bar {
                    background: #f8fafc;
                    border-top: 1px solid #e2e8f0;
                    border-bottom: 1px solid #e2e8f0;
                    padding: 10px 16px;
                }
                .preset-btn {
                    font-size: 0.82rem;
                    font-weight: 700;
                    border-radius: 20px;
                    padding: 6px 14px;
                    transition: all 0.2s ease;
                }
            </style>

            <!-- Permissions Configuration Section -->
            <div class="perm-matrix-wrapper">
                <!-- Header -->
                <div class="perm-matrix-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-primary bg-opacity-25 p-2 rounded-circle text-primary-light">
                            <i class="fas fa-user-shield fs-5 text-white"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-6 d-flex align-items-center gap-2">
                                <span>{{ __('Permissions Management / إدارة الصلاحيات') }}</span>
                                <span id="activeCountBadge" class="badge bg-primary rounded-pill px-2.5 py-1 text-white extra-small fw-bold">
                                    0 / 0 {{ __('Active') }}
                                </span>
                            </div>
                            <small class="text-white-50 extra-small">{{ __('Grant or revoke granular system permissions for this staff member.') }}</small>
                        </div>
                    </div>

                    <!-- Quick Action Presets -->
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-warning preset-btn text-dark shadow-xs" onclick="applyPreset('supervisor')">
                            <i class="fas fa-crown me-1 text-dark"></i> {{ __('Supervisor Preset (Full Access)') }}
                        </button>
                        <button type="button" class="btn btn-light preset-btn text-dark border shadow-xs" onclick="applyPreset('operator')">
                            <i class="fas fa-user-tag me-1 text-primary"></i> {{ __('Operator Preset (Standard)') }}
                        </button>
                        <button type="button" class="btn btn-outline-light preset-btn" onclick="toggleAllPermissions(true)">
                            <i class="fas fa-check-square me-1"></i> {{ __('Select All') }}
                        </button>
                        <button type="button" class="btn btn-outline-danger preset-btn" style="border-color: #f87171; color: #fca5a5;" onclick="toggleAllPermissions(false)">
                            <i class="fas fa-square me-1"></i> {{ __('Clear All') }}
                        </button>
                    </div>
                </div>

                <!-- Body Matrix -->
                <div class="p-3 bg-white">
                    @if(isset($availablePermissions))
                        @foreach($availablePermissions as $groupKey => $group)
                            <div class="mb-4">
                                <div class="perm-category-bar d-flex align-items-center justify-content-between rounded-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="{{ $group['icon'] }}" style="color: {{ $group['color'] ?? '#0284c7' }}; font-size: 1.1rem;"></i>
                                        <span class="fw-bold text-dark">{{ $group['label'] }}</span>
                                    </div>
                                    <span class="badge bg-secondary-subtle text-secondary extra-small">
                                        {{ count($group['permissions']) }} {{ __('Actions') }}
                                    </span>
                                </div>

                                <div class="row g-3">
                                    @foreach($group['permissions'] as $pKey => $pMeta)
                                        @php
                                            $isChecked = in_array($pKey, old('permissions', $userPermissions ?? []));
                                        @endphp
                                        <div class="col-md-6">
                                            <div class="perm-item-card {{ $isChecked ? 'is-active' : '' }}" onclick="toggleCardSwitch('{{ $pKey }}', event)">
                                                <div class="perm-icon-box">
                                                    <i class="{{ $pMeta['icon'] ?? 'fas fa-check-circle' }}"></i>
                                                </div>

                                                <div class="flex-grow-1">
                                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                        <span class="fw-bold text-dark small">{{ $pMeta['label'] }}</span>
                                                        @if(!empty($pMeta['badge']))
                                                            <span class="badge {{ $pMeta['badge_class'] ?? 'bg-secondary' }} extra-small px-2 py-0.5 text-nowrap">
                                                                {{ $pMeta['badge'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="extra-small text-muted" style="line-height: 1.35;">
                                                        {{ $pMeta['description'] }}
                                                    </div>
                                                </div>

                                                <div class="perm-switch-box form-check form-switch" onclick="event.stopPropagation();">
                                                    <input class="form-check-input perm-checkbox" 
                                                           type="checkbox" 
                                                           name="permissions[]" 
                                                           value="{{ $pKey }}" 
                                                           id="perm_{{ $pKey }}"
                                                           onchange="onPermSwitchChanged(this)"
                                                           {{ $isChecked ? 'checked' : '' }}>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <script>
                const supervisorPerms = @json($defaultSupervisorPerms ?? []);
                const operatorPerms = @json($defaultEmployeePerms ?? []);

                function updateActiveCount() {
                    const allCbs = document.querySelectorAll('.perm-checkbox');
                    const checkedCbs = document.querySelectorAll('.perm-checkbox:checked');
                    const badge = document.getElementById('activeCountBadge');
                    if (badge) {
                        badge.textContent = `${checkedCbs.length} / ${allCbs.length} {{ __('Active') }}`;
                    }
                }

                function onPermSwitchChanged(input) {
                    const card = input.closest('.perm-item-card');
                    if (card) {
                        if (input.checked) {
                            card.classList.add('is-active');
                        } else {
                            card.classList.remove('is-active');
                        }
                    }
                    updateActiveCount();
                }

                function toggleCardSwitch(pKey, event) {
                    // Prevent double triggering if clicked directly on input
                    if (event.target.tagName === 'INPUT') return;
                    const cb = document.getElementById('perm_' + pKey);
                    if (cb) {
                        cb.checked = !cb.checked;
                        onPermSwitchChanged(cb);
                    }
                }

                function applyPreset(preset) {
                    const permsToSet = preset === 'supervisor' ? supervisorPerms : operatorPerms;
                    document.querySelectorAll('.perm-checkbox').forEach(cb => {
                        cb.checked = permsToSet.includes(cb.value);
                        const card = cb.closest('.perm-item-card');
                        if (card) {
                            if (cb.checked) {
                                card.classList.add('is-active');
                            } else {
                                card.classList.remove('is-active');
                            }
                        }
                    });
                    if (preset === 'supervisor') {
                        const desInput = document.querySelector('input[name="designation"]');
                        if (desInput && !desInput.value.toLowerCase().includes('supervisor')) {
                            desInput.value = 'Supervisor / مشرف';
                        }
                    }
                    updateActiveCount();
                }

                function toggleAllPermissions(checked) {
                    document.querySelectorAll('.perm-checkbox').forEach(cb => {
                        cb.checked = checked;
                        const card = cb.closest('.perm-item-card');
                        if (card) {
                            if (checked) {
                                card.classList.add('is-active');
                            } else {
                                card.classList.remove('is-active');
                            }
                        }
                    });
                    updateActiveCount();
                }

                document.addEventListener('DOMContentLoaded', function() {
                    updateActiveCount();
                });
            </script>
            
            <div class="text-end">
                <a href="{{ route('employees.index') }}" class="btn btn-secondary px-3 shadow-xs me-2">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">{{ __('Update Employee') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

