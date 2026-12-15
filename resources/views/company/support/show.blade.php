@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $ticket->ticket_number }}: {{ $ticket->subject }}</h1>
        <a href="{{ route('company.support.index') }}" class="text-sm text-gray-500">&larr; Back</a>
    </div>

    <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 text-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <p class="text-gray-500">Priority: <strong>{{ ucfirst($ticket->priority) }}</strong> &bull; Status: <strong>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</strong></p>
        <div class="rounded-lg bg-gray-50 p-4 dark:bg-white/[0.02]">{{ $ticket->message }}</div>
        @if ($ticket->admin_reply)
            <div class="rounded-lg border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-800 dark:bg-brand-500/10">
                <p class="mb-1 text-xs font-semibold text-brand-600">Support Reply</p>
                <p>{{ $ticket->admin_reply }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
