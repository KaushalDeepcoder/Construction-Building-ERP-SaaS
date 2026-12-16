@php
    $isEdit = isset($customer);
@endphp

@if ($errors->any())
    <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Name *</label>
        <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('name')<p class="mt-1 text-xs text-error-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Email</label>
        <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('email')<p class="mt-1 text-xs text-error-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('phone')<p class="mt-1 text-xs text-error-600">{{ $message }}</p>@enderror
    </div>
    @if (! $isEdit)
        <div>
            <label class="mb-1 block text-sm font-medium">Opening Balance</label>
            <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        </div>
    @endif
</div>

<div>
    <label class="mb-1 block text-sm font-medium">Address</label>
    <textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('address', $customer->address ?? '') }}</textarea>
</div>

<div>
    <label class="mb-1 block text-sm font-medium">Notes</label>
    <textarea name="notes" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('notes', $customer->notes ?? '') }}</textarea>
</div>

<div class="flex items-center justify-between pt-2">
    <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active ?? true)) class="rounded border-gray-300" />
        Active Customer
    </label>
    <div class="flex items-center gap-2">
        <a href="{{ route('company.customers.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600">
            {{ $isEdit ? 'Update Customer' : 'Create Customer' }}
        </button>
    </div>
</div>
