@extends('admin.layouts.app')

@section('title', __('Inventory Dashboard'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-chart-pie text-primary me-2"></i>{{ __('Inventory Dashboard') }}</h2>
    <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="range" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
            <option value="today" {{ $range === 'today' ? 'selected' : '' }}>{{ __('Today') }}</option>
            <option value="week" {{ $range === 'week' ? 'selected' : '' }}>{{ __('This Week') }}</option>
            <option value="month" {{ $range === 'month' ? 'selected' : '' }}>{{ __('This Month') }}</option>
            <option value="year" {{ $range === 'year' ? 'selected' : '' }}>{{ __('This Year') }}</option>
            <option value="custom" {{ $range === 'custom' ? 'selected' : '' }}>{{ __('Custom') }}</option>
        </select>
        @if($range === 'custom')
            <input type="date" name="from" class="form-control form-control-sm" style="width: 140px;" value="{{ $from }}">
            <input type="date" name="to" class="form-control form-control-sm" style="width: 140px;" value="{{ $to }}">
            <button class="btn btn-primary-modern btn-sm">{{ __('Apply') }}</button>
        @endif
    </form>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Total Products') }}</div><div class="fw-bold fs-4">{{ $totalProducts }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Total Stock Qty') }}</div><div class="fw-bold fs-4">{{ number_format($totalQty) }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Stock Value (Cost)') }}</div><div class="fw-bold fs-4">{{ format_currency($stockValue) }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Low / Out of Stock') }}</div><div class="fw-bold fs-4"><span class="text-warning">{{ $lowStockCount }}</span> / <span class="text-danger">{{ $outOfStockCount }}</span></div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Purchases') }}</div><div class="fw-bold fs-5 text-primary">{{ format_currency($purchasesTotal) }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Purchase Returns') }}</div><div class="fw-bold fs-5 text-warning">{{ format_currency($purchaseReturnsTotal) }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Sales') }}</div><div class="fw-bold fs-5 text-success">{{ format_currency($salesTotal) }}</div></x-card>
    </div>
    <div class="col-xl-3 col-md-4 col-6">
        <x-card><div class="text-muted" style="font-size:0.78rem;">{{ __('Sales Returns') }}</div><div class="fw-bold fs-5 text-danger">{{ format_currency($salesReturnsTotal) }}</div></x-card>
    </div>
</div>

<div class="row g-4">
    <!-- Purchases vs Sales chart -->
    <div class="col-lg-8">
        <x-card>
            <h6 class="fw-bold text-dark mb-3">{{ __('Purchases vs Sales — Last 6 Months') }}</h6>
            <canvas id="pvChart" height="110"></canvas>
        </x-card>
    </div>

    <!-- Top selling -->
    <div class="col-lg-4">
        <x-card :padding="false">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0">{{ __('Top Selling Products') }}</h6></div>
            <x-table>
                <x-slot name="thead"><th>{{ __('Product') }}</th><th class="text-center">{{ __('Qty') }}</th><th class="text-end">{{ __('Total') }}</th></x-slot>
                @forelse($topProducts as $tp)
                <tr><td class="text-truncate" style="max-width:160px;font-size:0.82rem;">{{ tdb($tp->description) }}</td><td class="text-center">{{ rtrim(rtrim(number_format((float)$tp->qty,2),'0'),'.') }}</td><td class="text-end">{{ format_currency($tp->total) }}</td></tr>
                @empty
                <tr><td colspan="3" class="text-center py-4 text-muted">{{ __('No sales in this period.') }}</td></tr>
                @endforelse
            </x-table>
        </x-card>
    </div>

    <!-- Recent movements -->
    <div class="col-lg-6">
        <x-card :padding="false">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-exchange-alt text-info me-2"></i>{{ __('Recent Stock Movements') }}</h6></div>
            <x-table>
                <x-slot name="thead"><th>{{ __('Product') }}</th><th class="text-center">{{ __('Qty') }}</th><th class="text-center">{{ __('Balance') }}</th><th>{{ __('Type') }}</th></x-slot>
                @forelse($recentMovements as $m)
                @php $tc = str_contains($m->movement_type,'in') || str_contains($m->movement_type,'return_in') ? 'text-success' : 'text-danger'; @endphp
                <tr>
                    <td class="text-truncate" style="max-width:150px;font-size:0.82rem;">{{ $m->product->name ?? '---' }}</td>
                    <td class="text-center fw-bold {{ $m->qty_change >= 0 ? 'text-success' : 'text-danger' }}">{{ $m->qty_change >= 0 ? '+' : '' }}{{ $m->qty_change }}</td>
                    <td class="text-center">{{ $m->balance_after }}</td>
                    <td><span class="badge-soft badge-soft-secondary" style="font-size:0.7rem;">{{ __(ucwords(str_replace('_',' ',$m->movement_type))) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('No movements yet.') }}</td></tr>
                @endforelse
            </x-table>
        </x-card>
    </div>

    <!-- Low stock -->
    <div class="col-lg-6">
        <x-card :padding="false">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0"><i class="fas fa-exclamation-triangle text-warning me-2"></i>{{ __('Low Stock Products') }}</h6>
                <a href="{{ route('inventory.reports.stock', ['stock_status' => 'low']) }}" class="btn btn-light btn-sm">{{ __('View All') }}</a>
            </div>
            <x-table>
                <x-slot name="thead"><th>{{ __('Product') }}</th><th class="text-center">{{ __('Stock') }}</th><th class="text-center">{{ __('Reorder') }}</th></x-slot>
                @forelse($lowStockProducts as $p)
                <tr>
                    <td class="text-truncate" style="max-width:170px;font-size:0.82rem;">{{ $p->name }}</td>
                    <td class="text-center fw-bold text-warning">{{ (int)$p->stock }}</td>
                    <td class="text-center text-muted">{{ $p->reorder_level ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center py-4 text-muted">{{ __('No low stock products.') }}</td></tr>
                @endforelse
            </x-table>
        </x-card>
    </div>

    <!-- Recent purchases -->
    <div class="col-lg-6">
        <x-card :padding="false">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-shopping-cart text-primary me-2"></i>{{ __('Recent Purchases') }}</h6></div>
            <x-table>
                <x-slot name="thead"><th>{{ __('Purchase #') }}</th><th>{{ __('Supplier') }}</th><th class="text-end">{{ __('Total') }}</th></x-slot>
                @forelse($recentPurchases as $p)
                <tr>
                    <td><a href="{{ route('purchases.show', $p) }}" class="text-decoration-none fw-semibold">{{ $p->purchase_number }}</a></td>
                    <td style="font-size:0.82rem;">{{ $p->supplier->name ?? '---' }}</td>
                    <td class="text-end">{{ format_currency($p->grand_total) }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center py-4 text-muted">{{ __('No purchases yet.') }}</td></tr>
                @endforelse
            </x-table>
        </x-card>
    </div>

    <!-- Recent sales -->
    <div class="col-lg-6">
        <x-card :padding="false">
            <div class="card-header bg-white py-3"><h6 class="fw-bold text-dark mb-0"><i class="fas fa-cash-register text-success me-2"></i>{{ __('Recent Sales') }}</h6></div>
            <x-table>
                <x-slot name="thead"><th>{{ __('Invoice #') }}</th><th>{{ __('Customer') }}</th><th class="text-end">{{ __('Total') }}</th></x-slot>
                @forelse($recentSales as $inv)
                <tr>
                    <td><a href="{{ route('invoices.show', $inv) }}" class="text-decoration-none fw-semibold">{{ $inv->invoice_number }}</a></td>
                    <td style="font-size:0.82rem;">{{ $inv->customer->name ?? '---' }}</td>
                    <td class="text-end">{{ format_currency($inv->grand_total) }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="text-center py-4 text-muted">{{ __('No sales yet.') }}</td></tr>
                @endforelse
            </x-table>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('pvChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    { label: @json(__('Purchases')), data: @json($purchaseSeries), backgroundColor: 'rgba(13,110,253,0.7)' },
                    { label: @json(__('Sales')), data: @json($salesSeries), backgroundColor: 'rgba(25,135,84,0.7)' },
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } }, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
@endpush
