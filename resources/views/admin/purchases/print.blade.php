<!DOCTYPE html>
<html dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $purchase->purchase_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; color: #000; margin: 30px; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .header td { vertical-align: top; border: none; }
        .shop-name { font-size: 22px; font-weight: bold; }
        .doc-title { font-size: 20px; font-weight: bold; text-align: center; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table.items th, table.items td { border: 1px solid #999; padding: 6px 8px; }
        table.items th { background: #f0f0f0; }
        .totals { width: 280px; margin-left: auto; margin-top: 10px; border-collapse: collapse; }
        .totals td { padding: 4px 8px; }
        .totals .grand { font-weight: bold; font-size: 15px; border-top: 2px solid #000; }
        .meta td { padding: 3px 0; vertical-align: top; }
        .badge { display: inline-block; padding: 2px 10px; border: 1px solid #000; border-radius: 10px; font-size: 11px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 15px;">
        <button onclick="window.print()" style="padding: 8px 20px;">{{ __('Print') }}</button>
    </div>

    <table class="header">
        <tr>
            <td style="width: 50%;">
                <div class="shop-name">{{ $setting->company_name ?? ($setting->shop_name ?? '') }}</div>
                @if($setting->address ?? null)<div>{{ $setting->address }}</div>@endif
                @if($setting->phone ?? null)<div>{{ __('Phone') }}: {{ $setting->phone }}</div>@endif
            </td>
            <td style="width: 50%; text-align: center;">
                <div class="doc-title">{{ __('PURCHASE ORDER') }}</div>
                <div style="margin-top: 5px;">{{ $purchase->purchase_number }}</div>
                <span class="badge">{{ __(ucfirst($purchase->status)) }}</span>
            </td>
        </tr>
    </table>

    <table class="meta" style="width: 100%; margin-bottom: 10px;">
        <tr>
            <td style="width: 50%;">
                <strong>{{ __('Supplier') }}:</strong> {{ $purchase->supplier->name ?? '---' }}<br>
                @if($purchase->supplier?->company_name){{ $purchase->supplier->company_name }}<br>@endif
                @if($purchase->supplier?->phone){{ $purchase->supplier->phone }}@endif
            </td>
            <td style="width: 50%;">
                <strong>{{ __('Date') }}:</strong> {{ optional($purchase->purchase_date)->format('d M Y') }}<br>
                @if($purchase->due_date)<strong>{{ __('Due Date') }}:</strong> {{ $purchase->due_date->format('d M Y') }}<br>@endif
                @if($purchase->supplier_invoice_no)<strong>{{ __('Supplier Ref') }}:</strong> {{ $purchase->supplier_invoice_no }}<br>@endif
                <strong>{{ __('Payment Status') }}:</strong> {{ __(ucfirst($purchase->payment_status)) }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('Product / Description') }}</th>
                <th>{{ __('Qty') }}</th>
                <th>{{ __('Unit Cost') }}</th>
                <th>{{ __('Discount') }}</th>
                <th>{{ __('Tax') }}</th>
                <th>{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchase->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ rtrim(rtrim(number_format((float)$item->quantity, 2), '0'), '.') }}</td>
                <td>{{ format_currency($item->unit_cost) }}</td>
                <td>{{ format_currency($item->discount) }}</td>
                <td>{{ $item->tax_percentage }}%</td>
                <td>{{ format_currency($item->total) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('Subtotal') }}</td><td style="text-align: right;">{{ format_currency($purchase->subtotal) }}</td></tr>
        <tr><td>{{ __('Discount') }}</td><td style="text-align: right;">-{{ format_currency($purchase->total_discount) }}</td></tr>
        <tr><td>{{ __('Tax') }}</td><td style="text-align: right;">{{ format_currency($purchase->total_tax) }}</td></tr>
        <tr><td>{{ __('Additional Charges') }}</td><td style="text-align: right;">{{ format_currency($purchase->additional_charges) }}</td></tr>
        <tr class="grand"><td>{{ __('Grand Total') }}</td><td style="text-align: right;">{{ format_currency($purchase->grand_total) }}</td></tr>
        <tr><td>{{ __('Paid') }}</td><td style="text-align: right;">{{ format_currency($purchase->amount_paid) }}</td></tr>
        <tr><td>{{ __('Balance Due') }}</td><td style="text-align: right;">{{ format_currency($purchase->balance_due) }}</td></tr>
    </table>

    @if($purchase->notes)
    <div style="margin-top: 20px;"><strong>{{ __('Notes') }}:</strong> {{ $purchase->notes }}</div>
    @endif
</body>
</html>
