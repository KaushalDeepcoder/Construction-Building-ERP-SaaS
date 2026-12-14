@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Subscription Payments</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Reference</th>
                    <th class="px-5 py-3.5">Company</th>
                    <th class="px-5 py-3.5">Method</th>
                    <th class="px-5 py-3.5">Amount</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-5 py-3.5 font-medium">{{ $payment->payment_reference }}</td>
                        <td class="px-5 py-3.5">{{ $payment->tenant?->name }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $payment->payment_method }}</td>
                        <td class="px-5 py-3.5">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $payment->status }}</td>
                        <td class="px-5 py-3.5 text-right"><a href="{{ route('admin.payments.show', $payment) }}" class="text-xs font-medium text-brand-500 hover:underline">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payments->links() }}</div>
</div>
@endsection
