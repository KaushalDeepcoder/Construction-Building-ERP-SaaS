@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Edit Unit of Measurement</h1>
        <a href="{{ route('company.units.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.units.update', $unit) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Unit Name *</label>
                <input type="text" name="name" value="{{ old('name', $unit->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Short Name *</label>
                <input type="text" name="short_name" value="{{ old('short_name', $unit->short_name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Status</label>
                <select name="is_active" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="1" @selected(old('is_active', $unit->is_active ? '1' : '0') == '1')>Active</option>
                    <option value="0" @selected(old('is_active', $unit->is_active ? '1' : '0') == '0')>Inactive</option>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('company.units.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Cancel</a>
            <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600">Update Unit</button>
        </div>
    </form>
</div>
@endsection
