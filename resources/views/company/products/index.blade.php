@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Products / Materials</h1><a href="{{ route('company.products.create') }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white">+ Add Product</a></div>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">SKU</th><th class="px-5 py-3">Name</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Purchase / Selling</th><th class="px-5 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($products as $p)
                    <tr><td class="px-5 py-3">{{ $p->sku }}</td><td class="px-5 py-3 font-medium">{{ $p->name }}</td><td class="px-5 py-3">{{ $p->category?->name ?? '-' }}</td><td class="px-5 py-3">{{ $p->purchase_price }} / {{ $p->selling_price }}</td><td class="px-5 py-3 text-right space-x-2"><a href="{{ route('company.products.edit', $p) }}" class="text-xs text-brand-500">Edit</a><form method="POST" action="{{ route('company.products.destroy', $p) }}" class="inline">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Delete</button></form></td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $products->links() }}</div>
</div>
@endsection
