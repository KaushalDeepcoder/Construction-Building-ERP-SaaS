@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Sales Invoices</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Invoice #</th>
                    <th class="px-4 py-3 font-medium">Customer</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">VAT</th>
                    <th class="px-4 py-3 font-medium">Grand Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $invoice->number }}</td>
                        <td class="px-4 py-3">{{ $invoice->customer?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ optional($invoice->invoice_date)->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $invoice->total_vat, 2) }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $invoice->grand_total, 2) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($invoice->status) }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($invoice->status === 'draft')
                                <form method="POST" action="{{ route('company.invoices.confirm', $invoice) }}" class="inline">@csrf<button class="text-xs font-medium text-brand-500">Confirm</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
@endsection
