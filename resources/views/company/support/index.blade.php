@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold">Support Tickets</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('company.support.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <h2 class="text-base font-semibold">Submit New Ticket</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Subject *</label><input type="text" name="subject" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Priority *</label><select name="priority" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        </div>
        <div><label class="mb-1 block text-sm font-medium">Message *</label><textarea name="message" rows="3" required class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700"></textarea></div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white">Submit Ticket</button></div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-4 py-3 font-medium">Ticket #</th>
                    <th class="px-4 py-3 font-medium">Subject</th>
                    <th class="px-4 py-3 font-medium">Priority</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($tickets as $ticket)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $ticket->ticket_number }}</td>
                        <td class="px-4 py-3">{{ $ticket->subject }}</td>
                        <td class="px-4 py-3">{{ ucfirst($ticket->priority) }}</td>
                        <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('company.support.show', $ticket) }}" class="text-xs font-medium text-brand-500">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No support tickets yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
</div>
@endsection
