@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Roles &amp; Permissions</h1>
    @if (session('status'))<div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('company.roles.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <input type="text" name="name" required placeholder="Custom Role Name *" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            <input type="text" name="description" placeholder="Description" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
        <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white">+ Create Role</button>
    </form>
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800"><tr><th class="px-5 py-3">Role</th><th class="px-5 py-3">Users</th><th class="px-5 py-3">Type</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($roles as $r)
                    <tr><td class="px-5 py-3 font-medium">{{ $r->name }}</td><td class="px-5 py-3">{{ $r->users_count }}</td><td class="px-5 py-3">{{ $r->is_system ? 'System' : 'Custom' }}</td><td class="px-5 py-3 text-right">@if (!$r->is_system)<form method="POST" action="{{ route('company.roles.destroy', $r) }}">@csrf @method('DELETE')<button type="submit" class="text-xs text-error-500">Delete</button></form>@endif</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
