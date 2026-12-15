@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Returns</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">ID</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium">Site</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($returns as $ret)
                    <tr>
                        <td class="px-4 py-3 font-medium">#{{ $ret->id }}</td>
                        <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $ret->type)) }}</td>
                        <td class="px-4 py-3">{{ $ret->site?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ optional($ret->date)->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">{{ ucfirst($ret->status) }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($ret->status === 'pending')
                                <form method="POST" action="{{ route('company.returns.approve', $ret) }}" class="inline">@csrf<button class="text-xs font-medium text-brand-500">Approve</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No returns found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
</div>
@endsection
