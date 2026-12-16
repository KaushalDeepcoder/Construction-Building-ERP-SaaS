@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Return #{{ $orderReturn->id }}</h1>
            <p class="text-sm text-gray-500">
                Type: {{ ucfirst(str_replace('_', ' ', $orderReturn->type)) }} &bull; Date: {{ optional($orderReturn->date)->format('d/m/Y') }} &bull; Status: {{ ucfirst($orderReturn->status) }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if ($orderReturn->status === 'pending')
                <form method="POST" action="{{ route('company.returns.approve', $orderReturn) }}" class="inline">
                    @csrf
                    <button class="rounded-lg bg-success-600 px-4 py-2 text-sm font-medium text-white hover:bg-success-700">Approve & Restore Stock</button>
                </form>
            @endif
            <a href="{{ route('company.returns.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
        <div><span class="text-xs text-gray-500">Order #</span><p class="font-medium">{{ $orderReturn->order?->order_number ?? '-' }}</p></div>
        <div><span class="text-xs text-gray-500">Site</span><p class="font-medium">{{ $orderReturn->site?->name ?? '-' }}</p></div>
        @if ($orderReturn->reason)
            <div class="sm:col-span-2"><span class="text-xs text-gray-500">Reason</span><p class="text-sm">{{ $orderReturn->reason }}</p></div>
        @endif
    </div>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Return Qty</th>
                    <th class="px-5 py-3">Adjust Stock</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($orderReturn->items as $item)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $item->product?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $item->return_quantity }} {{ $item->product?->unit?->short_name }}</td>
                        <td class="px-5 py-3">{{ $item->adjust_stock ? 'Yes' : 'No' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
