@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Edit Company: {{ $tenant->name }}</h1>
        <a href="{{ route('admin.tenants.show', $tenant) }}" class="text-sm text-gray-500 hover:underline">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                @if ($tenant->logo_path)
                    <img id="tenant-logo-preview" src="{{ asset('storage/' . $tenant->logo_path) }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover" />
                    <span id="tenant-logo-placeholder" class="hidden text-xs font-medium text-gray-400">Logo</span>
                @else
                    <img id="tenant-logo-preview" src="" alt="" class="hidden h-full w-full object-cover" />
                    <span id="tenant-logo-placeholder" class="text-xs font-semibold text-gray-400">{{ strtoupper(substr($tenant->name, 0, 2)) }}</span>
                @endif
            </div>
            <div class="flex-1 space-y-1">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Replace Company Logo (JPG, PNG, WEBP, max 2MB)</label>
                <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" onchange="previewTenantLogo(this)" class="block w-full text-sm text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-600" />
                @if ($tenant->logo_path)
                    <label class="inline-flex items-center gap-2 text-xs text-error-600"><input type="checkbox" name="remove_logo" value="1" /> Remove current logo</label>
                @endif
                @error('logo')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Company Name *</label>
                <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Email *</label>
                <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Status *</label>
                <select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach (['pending', 'active', 'suspended', 'deactivated'] as $st)
                        <option value="{{ $st }}" @selected(old('status', $tenant->status) === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">City</label>
                <input type="text" name="city" value="{{ old('city', $tenant->city) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tax Number</label>
                <input type="text" name="tax_number" value="{{ old('tax_number', $tenant->tax_number) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white" />
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save Changes</button>
        </div>
    </form>
</div>
<script>
function previewTenantLogo(input) {
    const img = document.getElementById('tenant-logo-preview');
    const ph = document.getElementById('tenant-logo-placeholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            img.src = e.target.result;
            img.classList.remove('hidden');
            if (ph) ph.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
