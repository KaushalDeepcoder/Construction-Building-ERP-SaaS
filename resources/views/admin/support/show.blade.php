@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Ticket {{ $ticket->ticket_number }}</h1>
        <a href="{{ route('admin.support.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div>
            <h2 class="text-lg font-semibold">{{ $ticket->subject }}</h2>
            <p class="text-xs text-gray-500">{{ $ticket->tenant?->name ?? 'Platform' }} &bull; Priority: {{ ucfirst($ticket->priority) }}</p>
        </div>
        <div class="rounded-lg bg-gray-50 p-4 text-sm dark:bg-gray-800">{{ $ticket->message }}</div>

        <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="mb-1 block text-sm font-medium">Status</label>
                <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach (['open', 'in_progress', 'resolved', 'closed'] as $st)
                        <option value="{{ $st }}" @selected($ticket->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Admin Reply</label>
                <textarea name="admin_reply" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('admin_reply', $ticket->admin_reply) }}</textarea>
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Update Ticket</button></div>
        </form>
    </div>
</div>
@endsection
