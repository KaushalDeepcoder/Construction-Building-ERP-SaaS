@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Warehouses</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.warehouses.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="code" required placeholder="Code *" class="h-10 w-32 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="text" name="name" required placeholder="Warehouse Name *" class="h-10 flex-1 min-w-[180px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <select name="site_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Central / No Site</option>@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">+ Add Warehouse</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Code</th><th class="px-5 py-3">Name</th><th class="px-5 py-3">Site</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($warehouses as $w)
                    <tr><td class="px-5 py-3">{{ $w->code }}</td><td class="px-5 py-3 font-medium">{{ $w->name }}</td><td class="px-5 py-3">{{ $w->site?->name ?? 'Central' }}</td><td class="px-5 py-3 text-right"><form method="POST" action="{{ route('company.warehouses.destroy', $w) }}">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Delete</button></form></td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-gray-500">No warehouses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
