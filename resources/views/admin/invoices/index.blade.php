@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscription Invoices</h1>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Invoice #</th>
                    <th class="px-5 py-3.5">Company</th>
                    <th class="px-5 py-3.5">Total</th>
                    <th class="px-5 py-3.5">Due Date</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($invoices as $inv)
                    <tr>
                        <td class="px-5 py-3.5 font-medium">{{ $inv->invoice_number }}</td>
                        <td class="px-5 py-3.5">{{ $inv->tenant?->name }}</td>
                        <td class="px-5 py-3.5">{{ $inv->currency }} {{ number_format((float) $inv->total_amount, 2) }}</td>
                        <td class="px-5 py-3.5">{{ $inv->due_at?->format('Y-m-d') ?? '-' }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ str_replace('_', ' ', $inv->status) }}</td>
                        <td class="px-5 py-3.5 text-right"><a href="{{ route('admin.invoices.show', $inv) }}" class="text-xs font-medium text-brand-500 hover:underline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $invoices->links() }}</div>
</div>
@endsection
