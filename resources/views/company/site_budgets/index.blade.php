@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Site Budgets</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.site-budgets.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <select name="site_id" required class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach ($sites as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
        <input type="text" name="cost_head" required placeholder="Cost Head (e.g. Labor, Cement) *" class="h-10 flex-1 min-w-[180px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <input type="number" step="0.01" name="allocated_amount" required placeholder="Allocated *" class="h-10 w-36 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white">+ Allocate</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Site</th><th class="px-5 py-3">Cost Head</th><th class="px-5 py-3">Allocated</th><th class="px-5 py-3">Spent</th><th class="px-5 py-3">Remaining</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($budgets as $b)
                    <tr><td class="px-5 py-3 font-medium">{{ $b->site?->name }}</td><td class="px-5 py-3">{{ $b->cost_head }}</td><td class="px-5 py-3">{{ number_format((float) $b->allocated_amount, 2) }}</td><td class="px-5 py-3">{{ number_format((float) $b->spent_amount, 2) }}</td><td class="px-5 py-3">{{ number_format((float) $b->allocated_amount - (float) $b->spent_amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No budgets allocated yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
