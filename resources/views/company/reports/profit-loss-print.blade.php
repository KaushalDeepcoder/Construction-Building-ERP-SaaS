<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="profit-loss-print bg-white p-8 text-gray-900">
@php
    $totals = $report['totals'];
    $plPositive = $totals['profit_loss'] >= 0;
@endphp
<header class="mb-6 flex items-start justify-between gap-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $title }}</h1>
        <p class="mt-1 text-sm text-gray-500">Site: {{ $siteLabel }}</p>
        <p class="mt-1 text-sm text-gray-500">Period: {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</p>
        <p class="mt-1 text-xs text-gray-500">Generated {{ now()->format('d M Y, H:i') }} · Currency {{ $currencyCode }}</p>
    </div>
    <button type="button" class="print-action rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white" data-print-report>Print / Save as PDF</button>
</header>

<section class="mb-8">
    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-600">Summary</h2>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2">Site</th>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 text-right">Budget</th>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 text-right">Purchases</th>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 text-right">Direct Store Orders</th>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 text-right">Expenses</th>
                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 text-right">Profit / Loss</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['sites'] as $row)
                    <tr>
                        <td class="border border-gray-300 px-2 py-2">{{ $row['site_name'] }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($row['budget'], 2) }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($row['purchases'], 2) }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($row['direct_orders'], 2) }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($row['expenses'], 2) }}</td>
                        <td class="border border-gray-300 px-2 py-2 text-right {{ $row['profit_loss'] < 0 ? 'text-error-600' : '' }}">{{ number_format($row['profit_loss'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="font-semibold">
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2">Total</td>
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2 text-right">{{ number_format($totals['budget'], 2) }}</td>
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2 text-right">{{ number_format($totals['purchases'], 2) }}</td>
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2 text-right">{{ number_format($totals['direct_orders'], 2) }}</td>
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2 text-right">{{ number_format($totals['expenses'], 2) }}</td>
                    <td class="border border-gray-300 bg-gray-50 px-2 py-2 text-right {{ $plPositive ? '' : 'text-error-600' }}">{{ number_format($totals['profit_loss'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

@if ($siteLabel !== 'All sites')
    @foreach ([
        'purchases' => ['Purchases (incl. VAT)', ['Purchase #', 'Date', 'Converted Order', 'Amount']],
        'direct_orders' => ['Direct Store Orders', ['Order #', 'Date', 'Status', 'Amount']],
        'expenses' => ['Site Expenses', ['Reference', 'Date', 'Category', 'Amount']],
    ] as $key => [$sectionTitle, $sectionHeadings])
        @if (count($report['details'][$key]))
            <section class="mb-8">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-600">{{ $sectionTitle }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr>
                                @foreach ($sectionHeadings as $heading)
                                    <th class="border border-gray-300 bg-gray-100 px-2 py-2 {{ $loop->last ? 'text-right' : '' }}">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['details'][$key] as $detail)
                                <tr>
                                    @if ($key === 'purchases')
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['number'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['date'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['order_id'] ? 'Order #'.$detail['order_id'] : '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($detail['amount'], 2) }}</td>
                                    @elseif ($key === 'direct_orders')
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['number'] ?? ('Order #'.$detail['id']) }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['date'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['status'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($detail['amount'], 2) }}</td>
                                    @else
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['number'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['date'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2">{{ $detail['category'] }}</td>
                                        <td class="border border-gray-300 px-2 py-2 text-right">{{ number_format($detail['amount'], 2) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @endforeach
@endif
</body>
</html>
