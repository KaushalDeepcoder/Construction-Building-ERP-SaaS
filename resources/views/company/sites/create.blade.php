@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Add Site</h1><a href="{{ route('company.sites.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    @error('limit')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('company.sites.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Site Code *</label><input type="text" name="code" value="{{ old('code') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Site Name *</label><input type="text" name="name" value="{{ old('name') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Client Name</label><input type="text" name="client_name" value="{{ old('client_name') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Estimated Budget *</label><input type="number" step="0.01" name="estimated_budget" value="{{ old('estimated_budget', 0) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Status *</label><select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)<option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Location</label><input type="text" name="location" value="{{ old('location') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Create Site</button></div>
    </form>
</div>
@endsection
