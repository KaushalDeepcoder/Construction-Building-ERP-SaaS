@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Wastage</h1>
            <p class="text-sm text-gray-500">Track damaged or wasted materials and stock deductions.</p>
        </div>
        <a href="{{ route('company.wastage.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add Wastage</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <x-erp.filter-toolbar :action="route('company.wastage.index')" searchPlaceholder="Search product, site, reason..." :resetUrl="route('company.wastage.index')">
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Sites</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected((string) request('site_id') === (string) $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Site</th>
                    <th class="px-5 py-3">Qty</th>
                    <th class="px-5 py-3">Est. Cost</th>
                    <th class="px-5 py-3">Reason</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($wastages as $w)
                    <tr>
                        <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">{{ \App\Support\DateFormat::format($w->wastage_date) }}</td>
                        <td class="px-5 py-3 font-medium">
                            <a href="{{ route('company.wastage.show', $w) }}" class="text-brand-600 hover:underline">{{ $w->product?->name }}</a>
                        </td>
                        <td class="px-5 py-3">{{ $w->site?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $w->quantity }} {{ $w->product?->unit?->short_name }}</td>
                        <td class="px-5 py-3 font-medium">{{ \App\Support\Money::format($w->estimated_cost, $defaultCurrencyCode) }}</td>
                        <td class="px-5 py-3 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($w->reason, 40) ?: '-' }}</td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :viewUrl="route('company.wastage.show', $w)"
                                :deleteUrl="route('company.wastage.destroy', $w)"
                                deleteConfirm="Delete wastage record and restore stock?"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-500">No wastage recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $wastages->links() }}</div>
</div>
@endsection
