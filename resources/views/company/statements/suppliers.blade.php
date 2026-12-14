@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Supplier Statements</h1>
    <form method="GET" class="flex gap-3">
        <select name="supplier_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected($selectedSupplier?->id === $s->id)>{{ $s->name }}</option>@endforeach
        </select>
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">Load Statement</button>
    </form>
    @if ($selectedSupplier)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <h2 class="text-lg font-semibold">{{ $selectedSupplier->name }} &mdash; Current Balance: {{ number_format((float) $selectedSupplier->current_balance, 2) }}</h2>
            <p class="mt-2 text-sm text-gray-500">Purchases: {{ $purchases->count() }} &bull; Payments: {{ $payments->count() }}</p>
        </div>
    @endif
</div>
@endsection
