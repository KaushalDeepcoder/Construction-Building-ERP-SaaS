@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Support Management</h1>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                <tr>
                    <th class="px-5 py-3.5">Ticket #</th>
                    <th class="px-5 py-3.5">Subject</th>
                    <th class="px-5 py-3.5">Company</th>
                    <th class="px-5 py-3.5">Priority</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($tickets as $ticket)
                    <tr>
                        <td class="px-5 py-3.5 font-medium">{{ $ticket->ticket_number }}</td>
                        <td class="px-5 py-3.5">{{ $ticket->subject }}</td>
                        <td class="px-5 py-3.5">{{ $ticket->tenant?->name ?? 'Platform' }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ $ticket->priority }}</td>
                        <td class="px-5 py-3.5 capitalize">{{ str_replace('_', ' ', $ticket->status) }}</td>
                        <td class="px-5 py-3.5 text-right"><a href="{{ route('admin.support.show', $ticket) }}" class="text-xs font-medium text-brand-500 hover:underline">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-center text-gray-500">No support tickets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $tickets->links() }}</div>
</div>
@endsection
