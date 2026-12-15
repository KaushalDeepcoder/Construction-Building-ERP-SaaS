@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Edit Customer</h1><a href="{{ route('company.customers.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    <form method="POST" action="{{ route('company.customers.update', $customer) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Code *</label><input type="text" name="code" value="{{ old('code', $customer->code) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Name *</label><input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Phone</label><input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Tax / TIN Number</label><input type="text" name="tax_number" value="{{ old('tax_number', $customer->tax_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Opening Balance</label><input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', $customer->opening_balance) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <div><label class="mb-1 block text-sm font-medium">Address</label><textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('address', $customer->address) }}</textarea></div>
        <div><label class="mb-1 block text-sm font-medium">Notes</label><textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes', $customer->notes) }}</textarea></div>
        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active)) class="rounded border-gray-300" /> Active</label>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Update Customer</button>
        </div>
    </form>
</div>
@endsection
