<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111827; margin: 40px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 24px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #e5e7eb; padding: 10px; text-align: left; font-size: 14px; }
        .table th { background: #f9fafb; }
        .totals { margin-top: 20px; text-align: right; font-size: 14px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Print / Save as PDF</button>
    </div>
    <div class="header">
        <div>
            <h2 style="margin:0;">{{ \App\Models\PlatformSetting::getValue('general', 'platform_name', 'Construction Building ERP SaaS') }}</h2>
            <p style="margin:4px 0; color:#6b7280;">{{ \App\Models\PlatformSetting::getValue('general', 'support_email', 'support@example.com') }}</p>
        </div>
        <div style="text-align:right;">
            <h3 style="margin:0;">INVOICE {{ $invoice->invoice_number }}</h3>
            <p style="margin:4px 0;">Issued: {{ optional($invoice->issued_at)->format('Y-m-d') }} | Status: {{ strtoupper($invoice->status) }}</p>
        </div>
    </div>
    <div>
        <strong>Billed To:</strong> {{ $invoice->tenant?->name }} ({{ $invoice->tenant?->email }})
    </div>
    <table class="table">
        <thead><tr><th>Plan</th><th>Billing Cycle</th><th>Subtotal</th><th>Tax</th><th>Total</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $invoice->subscription?->plan?->name ?? '-' }}</td>
                <td>{{ ucfirst($invoice->subscription?->billing_cycle ?? '-') }}</td>
                <td>{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td>
                <td>{{ $invoice->currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</td>
                <td><strong>{{ $invoice->currency }} {{ number_format((float) $invoice->total_amount, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
