@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold">{{ $supplier->name }}</h1>
                <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    {{ $supplier->supplier_type ?? 'General Supplier' }}
                </span>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $supplier->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-500">Code: {{ $supplier->code ?: '-' }} &bull; Added {{ $supplier->created_at ? $supplier->created_at->format('d/m/Y') : '-' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('company.suppliers.edit', $supplier) }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">Edit Supplier</a>
            <a href="{{ route('company.suppliers.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back</a>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-800">
        @php
            $tabs = [
                'overview' => 'Overview',
                'purchases' => 'Purchases (' . ($supplier->purchases_count ?? 0) . ')',
                'payments' => 'Payments (' . ($supplier->payments_count ?? 0) . ')',
                'notes' => 'Credit/Debit Notes (' . ($supplier->credit_debit_notes_count ?? 0) . ')',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <a href="{{ route('company.suppliers.show', ['supplier' => $supplier, 'tab' => $key]) }}"
               class="border-b-2 px-4 py-2.5 text-sm font-medium transition {{ $activeTab === $key ? 'border-brand-500 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($activeTab === 'overview')
        <div class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-6 sm:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]">
            <div><span class="text-xs text-gray-500">Supplier Name</span><p class="font-medium">{{ $supplier->name }}</p></div>
            <div><span class="text-xs text-gray-500">Supplier Type</span><p class="font-medium">{{ $supplier->supplier_type ?? 'General Supplier' }}</p></div>
            <div><span class="text-xs text-gray-500">Email</span><p class="font-medium">{{ $supplier->email ?: '-' }}</p></div>
            <div><span class="text-xs text-gray-500">Phone</span><p class="font-medium">{{ $supplier->phone ?: '-' }}</p></div>
            <div><span class="text-xs text-gray-500">TIN Number</span><p class="font-medium">{{ $supplier->tin_number ?: '-' }}</p></div>
            <div><span class="text-xs text-gray-500">Current Balance</span><p class="font-medium">{{ \App\Support\Money::format($supplier->current_balance ?? 0) }}</p></div>
            <div class="sm:col-span-2"><span class="text-xs text-gray-500">Address</span><p class="font-medium">{{ $supplier->address ?: '-' }}</p></div>
            <div class="sm:col-span-2"><span class="text-xs text-gray-500">Description</span><p class="text-sm text-gray-700 dark:text-gray-300">{{ $supplier->description ?: '-' }}</p></div>
        </div>
    @elseif ($activeTab === 'purchases')
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Total Amount</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($purchases as $p)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">{{ $p->reference_no }}</td>
                            <td class="px-5 py-3">{{ $p->purchase_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3">{{ \App\Support\Money::format($p->total_amount ?? 0) }}</td>
                            <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $p->status ?? '-') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No purchases found for this supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases)<div>{{ $purchases->links() }}</div>@endif
    @elseif ($activeTab === 'payments')
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($payments as $pay)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">{{ $pay->reference_no }}</td>
                            <td class="px-5 py-3">{{ $pay->payment_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $pay->payment_method ?? '-') }}</td>
                            <td class="px-5 py-3">{{ \App\Support\Money::format($pay->amount ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No payments found for this supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments)<div>{{ $payments->links() }}</div>@endif
    @elseif ($activeTab === 'notes')
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <tr>
                        <th class="px-5 py-3">Document #</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Kind</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($notes as $note)
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs">{{ $note->document_number }}</td>
                            <td class="px-5 py-3">{{ $note->note_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $note->note_kind ?? '-') }}</td>
                            <td class="px-5 py-3">{{ \App\Support\Money::format($note->adjustment_amount ?? 0) }}</td>
                            <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $note->status ?? '-') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No credit/debit notes found for this supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($notes)<div>{{ $notes->links() }}</div>@endif
    @endif
</div>
@endsection
