@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Product Categories</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.categories.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="name" required placeholder="Category Name *" class="h-10 flex-1 min-w-[200px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="description" placeholder="Description" class="h-10 flex-1 min-w-[200px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">+ Add Category</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Name</th><th class="px-5 py-3">Products</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($categories as $cat)
                    <tr><td class="px-5 py-3 font-medium">{{ $cat->name }}</td><td class="px-5 py-3">{{ $cat->products_count }}</td><td class="px-5 py-3 text-right"><form method="POST" action="{{ route('company.categories.destroy', $cat) }}">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Delete</button></form></td></tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-6 text-center text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
