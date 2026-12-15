@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ request()->routeIs('company.lpos.*') ? 'LPOs' : 'Orders' }}</h1>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Order #</th>
                    <th class="px-4 py-3 font-medium">Site</th>
                    <th class="px-4 py-3 font-medium">Priority</th>
                    <th class="px-4 py-3 font-medium">Grand Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $order->order_number }}</td>
                        <td class="px-4 py-3">{{ $order->site?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ ucfirst($order->priority) }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $order->grand_total, 2) }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium dark:bg-gray-800">{{ ucfirst($order->status) }}</span></td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @if ($order->status === 'pending')
                                <form method="POST" action="{{ route('company.orders.approve', $order) }}" class="inline">@csrf<button class="text-xs font-medium text-brand-500">Approve</button></form>
                            @elseif ($order->status === 'approved')
                                <form method="POST" action="{{ route('company.orders.deliver', $order) }}" class="inline">@csrf<button class="text-xs font-medium text-brand-500">Dispatch</button></form>
                            @elseif ($order->status === 'outfordelivery')
                                <form method="POST" action="{{ route('company.orders.complete', $order) }}" class="inline">@csrf<button class="text-xs font-medium text-success-600">Deliver</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection
