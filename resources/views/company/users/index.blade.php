@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Company Users</h1>
        <a href="{{ route('company.users.create') }}" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600">+ Add User</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Name</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Role</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($users as $u)
                    <tr>
                        <td class="px-5 py-3.5 font-medium">{{ $u->name }}</td>
                        <td class="px-5 py-3.5">{{ $u->email }}</td>
                        <td class="px-5 py-3.5">{{ $u->roles->pluck('name')->join(', ') ?: 'No Role' }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $u->status }}</td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route('company.users.edit', $u) }}" class="text-xs font-medium text-brand-500 hover:underline">Edit</a>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('company.users.destroy', $u) }}" class="inline">@csrf @method('DELETE')<button type="submit" class="text-xs font-medium text-error-500 hover:underline">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-gray-500">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $users->links() }}</div>
</div>
@endsection
