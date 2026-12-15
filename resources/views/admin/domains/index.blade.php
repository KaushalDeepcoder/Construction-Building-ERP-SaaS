@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">Domain Management</h1>
            <p class="mt-1 text-sm text-gray-500">Manage shared platform domains, custom domains, verification, and company mappings.</p>
        </div>
        <a href="{{ route('admin.domains.create') }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">+ Add Domain</a>
    </div>

    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>@endif

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr><th class="px-5 py-3">Domain</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Companies</th><th class="px-5 py-3">Verified</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($domains as $d)
                    @php
                        $assignedCount = ($d->tenants_count ?? 0) + ($d->companies_count ?? 0);
                    @endphp
                    <tr>
                        <td class="px-5 py-3 font-medium"><a href="{{ route('admin.domains.show', $d) }}" class="text-brand-500 hover:underline">{{ $d->domain }}</a></td>
                        <td class="px-5 py-3 capitalize">{{ $d->type }}</td>
                        <td class="px-5 py-3">{{ $d->tenants_count }}</td>
                        <td class="px-5 py-3">{{ $d->is_verified ? 'Verified' : 'Unverified' }}</td>
                        <td class="px-5 py-3 capitalize">{{ $d->status }}</td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route('admin.domains.show', $d) }}" class="text-xs text-brand-500 hover:underline">Manage</a>
                            @if ($assignedCount > 0)
                                <span class="text-xs text-gray-400 cursor-not-allowed" title="Remove assigned companies first">In Use</span>
                            @else
                                <form method="POST" action="{{ route('admin.domains.destroy', $d) }}" class="inline" onsubmit="return confirm('Delete this domain?')">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500 hover:underline">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No domains configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $domains->links() }}</div>
</div>
@endsection
