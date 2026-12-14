@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Sites / Projects</h1>
        <a href="{{ route('company.sites.create') }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Add Site</a>
    </div>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Code</th><th class="px-5 py-3">Name</th><th class="px-5 py-3">Client</th><th class="px-5 py-3">Budget</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($sites as $site)
                    <tr>
                        <td class="px-5 py-3">{{ $site->code }}</td>
                        <td class="px-5 py-3 font-medium">{{ $site->name }}</td>
                        <td class="px-5 py-3">{{ $site->client_name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ number_format((float) $site->estimated_budget, 2) }}</td>
                        <td class="px-5 py-3 capitalize">{{ str_replace('_', ' ', $site->status) }}</td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route('company.sites.edit', $site) }}" class="text-xs text-brand-500 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('company.sites.destroy', $site) }}" class="inline">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500 hover:underline">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No sites found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $sites->links() }}</div>
</div>
@endsection
