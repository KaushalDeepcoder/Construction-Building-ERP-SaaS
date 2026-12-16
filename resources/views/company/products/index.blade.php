@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Products</h1>
        <a href="{{ route('company.products.create') }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Add Product</a>
    </div>
    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3">Image</th>
                    <th class="px-5 py-3">SKU</th>
                    <th class="px-5 py-3">Product Name</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3">Unit (Stock)</th>
                    <th class="px-5 py-3">Price</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($products as $p)
                    @php
                        $primaryImage = $p->images->firstWhere('is_primary', true) ?? $p->images->first();
                    @endphp
                    <tr>
                        <td class="px-5 py-3">
                            @if ($primaryImage)
                                <button
                                    type="button"
                                    data-lightbox-src="{{ asset('storage/' . $primaryImage->image_path) }}"
                                    data-lightbox-title="{{ $p->name }}"
                                    class="group relative block cursor-pointer rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
                                    title="Click to preview"
                                >
                                    <img src="{{ asset('storage/' . $primaryImage->image_path) }}" alt="{{ $p->name }}" class="h-10 w-10 rounded-lg border border-gray-200 object-cover transition group-hover:opacity-85 dark:border-gray-700" />
                                </button>
                            @else
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg border border-dashed border-gray-300 text-xs text-gray-400 dark:border-gray-700">-</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $p->sku }}</td>
                        <td class="px-5 py-3 font-medium">{{ $p->name }}</td>
                        <td class="px-5 py-3">{{ $p->category?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $p->unit?->short_name ?? $p->unit?->name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ \App\Support\Money::format($p->selling_price ?? $p->purchase_price ?? 0) }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $p->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                {{ $p->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route('company.products.edit', $p) }}" class="text-xs text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('company.products.destroy', $p) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-error-500 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-6 text-center text-gray-500">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $products->links() }}</div>
</div>

<div data-image-lightbox class="hidden fixed inset-0 z-50 items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
        <div class="flex items-center justify-between bg-brand-500 px-5 py-3 text-white">
            <h3 data-lb-title class="truncate text-sm font-semibold">Image Preview</h3>
            <button type="button" data-lb-close class="rounded-md px-2 py-0.5 text-lg leading-none text-white/90 hover:bg-white/15 hover:text-white">&times;</button>
        </div>
        <div class="flex max-h-[75vh] items-center justify-center bg-white p-4 dark:bg-gray-900">
            <img data-lb-img src="" alt="" class="max-h-[68vh] w-auto max-w-full rounded-lg object-contain" />
        </div>
    </div>
</div>
@endsection
