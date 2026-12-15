@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Add Supplier</h1><a href="{{ route('company.suppliers.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    <form method="POST" action="{{ route('company.suppliers.store') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Code *</label><input type="text" name="code" value="{{ old('code') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Name *</label><input type="text" name="name" value="{{ old('name') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Supplier Type</label><select name="supplier_type" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="General Supplier">General Supplier</option><option value="LPO Supplier">LPO Supplier</option><option value="Overseas Supplier">Overseas Supplier</option></select></div>
            <div><label class="mb-1 block text-sm font-medium">TIN Number</label><input type="text" name="tin_number" value="{{ old('tin_number') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Phone</label><input type="text" name="phone" value="{{ old('phone') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">GST / Tax Number</label><input type="text" name="gst_no" value="{{ old('gst_no') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Opening Balance</label><input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <div><label class="mb-1 block text-sm font-medium">Address</label><textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('address') }}</textarea></div>
        <div><label class="mb-1 block text-sm font-medium">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description') }}</textarea></div>
        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300" /> Active</label>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Create Supplier</button>
        </div>
    </form>
</div>
@endsection
