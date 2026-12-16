@php
    $selectedType = old('supplier_type', $supplier->supplier_type ?? 'General Supplier');
    $selectedStatus = old('status', ($supplier->is_active ?? true) ? 'active' : 'inactive');
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Name <span class="text-error-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $supplier->name ?? '') }}" placeholder="Enter supplier name" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('name')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Type <span class="text-error-500">*</span></label>
        <select name="supplier_type" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            @foreach ($supplierTypes as $type)
                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>
            @endforeach
        </select>
        @error('supplier_type')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Email</label>
        <input type="email" name="email" value="{{ old('email', $supplier->email ?? '') }}" placeholder="Enter email" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('email')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}" placeholder="Enter phone number" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('phone')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">TIN Number</label>
        <input type="text" name="tin_number" value="{{ old('tin_number', $supplier->tin_number ?? '') }}" placeholder="Enter TIN number" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        @error('tin_number')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Status <span class="text-error-500">*</span></label>
        <select name="status" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="active" @selected($selectedStatus === 'active')>Active</option>
            <option value="inactive" @selected($selectedStatus === 'inactive')>Inactive</option>
        </select>
        @error('status')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Address</label>
        <textarea name="address" rows="3" placeholder="Enter address" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('address', $supplier->address ?? '') }}</textarea>
        @error('address')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Description</label>
        <textarea name="description" rows="3" placeholder="Enter description" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description', $supplier->description ?? '') }}</textarea>
        @error('description')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
    </div>
</div>

<div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
    <a href="{{ route('company.suppliers.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
    <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">{{ $submitLabel ?? 'Add Supplier' }}</button>
</div>
