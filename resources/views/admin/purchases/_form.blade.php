@php
    $isEdit = isset($purchase) && $purchase;
    $action = $isEdit ? route('purchases.update', $purchase) : route('purchases.store');
    $method = $isEdit ? 'PUT' : 'POST';
    $items = $isEdit ? $purchase->items : collect([(object)['product_id' => null, 'description' => '', 'quantity' => 1, 'unit_cost' => 0, 'discount' => 0, 'tax_percentage' => 0]]);
@endphp

<x-card>
    <form action="{{ $action }}" method="POST" id="purchaseForm">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-truck text-primary me-2"></i>{{ __('Purchase Details') }}</h6>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Purchase Number') }}</label>
                <input type="text" class="form-control bg-light" readonly value="{{ $purchase->purchase_number ?? $purchaseNumber }}">
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Supplier') }} <span class="text-danger">*</span></label>
                <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                    <option value="">-- {{ __('Select Supplier') }} --</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" {{ old('supplier_id', $isEdit ? $purchase->supplier_id : request('supplier_id')) == $supplier->id ? 'selected' : '' }}>
                            {{ $supplier->localized_name }}{{ $supplier->company_name ? ' (' . $supplier->company_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('supplier_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Supplier Invoice / Reference No') }}</label>
                <input type="text" name="supplier_invoice_no" class="form-control @error('supplier_invoice_no') is-invalid @enderror" value="{{ old('supplier_invoice_no', $isEdit ? $purchase->supplier_invoice_no : '') }}">
                @error('supplier_invoice_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Purchase Date') }} <span class="text-danger">*</span></label>
                <input type="date" name="purchase_date" class="form-control @error('purchase_date') is-invalid @enderror" value="{{ old('purchase_date', $isEdit ? optional($purchase->purchase_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                @error('purchase_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Due Date') }}</label>
                <input type="date" name="due_date" class="form-control @error('due_date') is-invalid @enderror" value="{{ old('due_date', $isEdit ? optional($purchase->due_date)->format('Y-m-d') : '') }}">
                @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @unless($isEdit)
            <div class="col-md-3 mb-3">
                <label class="form-label fw-semibold text-dark">{{ __('Status') }}</label>
                <select name="status" class="form-select">
                    <option value="draft" {{ old('status', 'draft') == 'draft' ? 'selected' : '' }}>{{ __('Draft (no stock change)') }}</option>
                    <option value="received" {{ old('status') == 'received' ? 'selected' : '' }}>{{ __('Received (add stock now)') }}</option>
                </select>
            </div>
            @endunless
        </div>

        <hr>

        <h6 class="fw-bold text-dark mb-3"><i class="fas fa-boxes text-success me-2"></i>{{ __('Purchase Items') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle" id="itemsTable">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 220px;">{{ __('Product') }}</th>
                        <th style="min-width: 200px;">{{ __('Description') }}</th>
                        <th class="text-center" style="width: 90px;">{{ __('Qty') }}</th>
                        <th class="text-center" style="width: 120px;">{{ __('Unit Cost') }}</th>
                        <th class="text-center" style="width: 110px;">{{ __('Discount') }}</th>
                        <th class="text-center" style="width: 90px;">{{ __('Tax %') }}</th>
                        <th class="text-center" style="width: 120px;">{{ __('Total') }}</th>
                        <th style="width: 45px;"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                    @foreach($items as $i => $item)
                    <tr class="item-row">
                        <td>
                            <select name="items[{{ $i }}][product_id]" class="form-select form-select-sm product-select">
                                <option value="">-- {{ __('Select Product') }} --</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" data-price="{{ $product->purchase_price }}" data-name="{{ $product->name }}" {{ ($item->product_id ?? null) == $product->id ? 'selected' : '' }}>
                                        {{ $product->name }}{{ $product->sku ? ' (' . $product->sku . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="text" name="items[{{ $i }}][description]" class="form-control form-control-sm" value="{{ $item->description ?? '' }}" required></td>
                        <td><input type="number" step="0.01" min="0.01" name="items[{{ $i }}][quantity]" class="form-control form-control-sm text-center qty-input" value="{{ $item->quantity ?? 1 }}" required></td>
                        <td><input type="number" step="0.01" min="0" name="items[{{ $i }}][unit_cost]" class="form-control form-control-sm text-center cost-input" value="{{ $item->unit_cost ?? 0 }}" required></td>
                        <td><input type="number" step="0.01" min="0" name="items[{{ $i }}][discount]" class="form-control form-control-sm text-center disc-input" value="{{ $item->discount ?? 0 }}"></td>
                        <td><input type="number" step="0.01" min="0" max="100" name="items[{{ $i }}][tax_percentage]" class="form-control form-control-sm text-center tax-input" value="{{ $item->tax_percentage ?? 0 }}"></td>
                        <td class="text-center line-total fw-bold">0.00</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-light btn-sm rounded-circle remove-row" title="{{ __('Remove') }}">
                                <i class="fas fa-times text-danger"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-light btn-sm mb-3" id="addRow">
            <i class="fas fa-plus me-1"></i> {{ __('Add Item') }}
        </button>

        <div class="row justify-content-end">
            <div class="col-md-5">
                <div class="p-3 bg-light-subtle rounded-3 border">
                    <div class="d-flex justify-content-between mb-1"><span>{{ __('Subtotal') }}</span><span id="sumSubtotal">0.00</span></div>
                    <div class="d-flex justify-content-between mb-1"><span>{{ __('Item Discounts') }}</span><span id="sumItemDiscounts">0.00</span></div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>{{ __('Header Discount') }}</span>
                        <input type="number" step="0.01" min="0" name="discount" id="headerDiscount" class="form-control form-control-sm text-end" style="width: 130px;" value="{{ old('discount', $isEdit ? $purchase->total_discount - $items->sum('discount') : 0) }}">
                    </div>
                    <div class="d-flex justify-content-between mb-1"><span>{{ __('Tax') }}</span><span id="sumTax">0.00</span></div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>{{ __('Additional Charges') }}</span>
                        <input type="number" step="0.01" min="0" name="additional_charges" id="additionalCharges" class="form-control form-control-sm text-end" style="width: 130px;" value="{{ old('additional_charges', $isEdit ? $purchase->additional_charges : 0) }}">
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold fs-5"><span>{{ __('Grand Total') }}</span><span id="sumGrand">0.00</span></div>
                </div>
            </div>
        </div>

        <div class="col-12 mt-3">
            <label class="form-label fw-semibold text-dark">{{ __('Notes') }}</label>
            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2">{{ old('notes', $isEdit ? $purchase->notes : '') }}</textarea>
            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="text-end border-top pt-3 mt-3">
            <a href="{{ $isEdit ? route('purchases.show', $purchase) : route('purchases.index') }}" class="btn btn-secondary me-2">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary-modern">
                <i class="fas fa-save me-1"></i> {{ $isEdit ? __('Update Purchase') : __('Save Purchase') }}
            </button>
        </div>
    </form>
</x-card>

@push('scripts')
<script>
(function () {
    const tbody = document.getElementById('itemsBody');
    const products = @json($products->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => (float) $p->purchase_price])->values());
    let rowIndex = {{ $isEdit ? $items->count() : 1 }};

    function money(v) { return (Math.round(v * 100) / 100).toFixed(2); }

    function calcRow(row) {
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
        const cost = parseFloat(row.querySelector('.cost-input').value) || 0;
        const disc = parseFloat(row.querySelector('.disc-input').value) || 0;
        const tax = parseFloat(row.querySelector('.tax-input').value) || 0;
        const base = qty * cost;
        const taxable = Math.max(0, base - disc);
        const line = taxable + taxable * tax / 100;
        row.querySelector('.line-total').textContent = money(line);
        return { base, disc, taxAmt: taxable * tax / 100 };
    }

    function recalc() {
        let subtotal = 0, itemDisc = 0, tax = 0;
        tbody.querySelectorAll('.item-row').forEach(r => {
            const c = calcRow(r);
            subtotal += c.base; itemDisc += c.disc; tax += c.taxAmt;
        });
        const headerDisc = parseFloat(document.getElementById('headerDiscount').value) || 0;
        const charges = parseFloat(document.getElementById('additionalCharges').value) || 0;
        const grand = subtotal - (itemDisc + headerDisc) + tax + charges;
        document.getElementById('sumSubtotal').textContent = money(subtotal);
        document.getElementById('sumItemDiscounts').textContent = money(itemDisc);
        document.getElementById('sumTax').textContent = money(tax);
        document.getElementById('sumGrand').textContent = money(grand);
    }

    function bindRow(row) {
        row.querySelector('.product-select').addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.dataset.price) {
                row.querySelector('.cost-input').value = opt.dataset.price;
                if (!row.querySelector('[name$="[description]"]').value) {
                    row.querySelector('[name$="[description]"]').value = opt.dataset.name;
                }
            }
            recalc();
        });
        row.querySelectorAll('input').forEach(i => i.addEventListener('input', recalc));
        row.querySelector('.remove-row').addEventListener('click', function () {
            if (tbody.querySelectorAll('.item-row').length > 1) { row.remove(); recalc(); }
        });
    }

    document.getElementById('addRow').addEventListener('click', function () {
        const first = tbody.querySelector('.item-row');
        const clone = first.cloneNode(true);
        clone.querySelectorAll('select,input').forEach(el => {
            const name = el.getAttribute('name').replace(/items\[\d+\]/, 'items[' + rowIndex + ']');
            el.setAttribute('name', name);
            if (el.type !== 'hidden') el.value = el.classList.contains('qty-input') ? 1 : (el.classList.contains('cost-input') || el.classList.contains('disc-input') || el.classList.contains('tax-input') ? 0 : '');
        });
        clone.querySelector('.line-total').textContent = '0.00';
        tbody.appendChild(clone);
        bindRow(clone);
        rowIndex++;
        recalc();
    });

    document.getElementById('headerDiscount').addEventListener('input', recalc);
    document.getElementById('additionalCharges').addEventListener('input', recalc);

    tbody.querySelectorAll('.item-row').forEach(bindRow);
    recalc();
})();
</script>
@endpush
