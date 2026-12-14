@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Edit Site: {{ $site->name }}</h1><a href="{{ route('company.sites.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    <form method="POST" action="{{ route('company.sites.update', $site) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Site Code *</label><input type="text" name="code" value="{{ old('code', $site->code) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Site Name *</label><input type="text" name="name" value="{{ old('name', $site->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Client Name</label><input type="text" name="client_name" value="{{ old('client_name', $site->client_name) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Estimated Budget *</label><input type="number" step="0.01" name="estimated_budget" value="{{ old('estimated_budget', $site->estimated_budget) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Status *</label><select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)<option value="{{ $st }}" @selected($site->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Location</label><input type="text" name="location" value="{{ old('location', $site->location) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Save Site</button></div>
    </form>
</div>
@endsection
