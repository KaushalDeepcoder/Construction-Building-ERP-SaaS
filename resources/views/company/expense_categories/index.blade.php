@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Expense Categories</h1>
            <p class="text-sm text-gray-500">Manage expense categories used when recording expenses.</p>
        </div>
        <a href="{{ route('company.expenses.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Back to Expenses</a>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('company.expense-categories.store') }}" class="flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Category Name *" class="h-10 flex-1 min-w-[220px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300" />
            <span>Active</span>
        </label>
        <button type="submit" class="h-10 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white hover:bg-brand-600">+ Add Category</button>
    </form>

    <x-erp.filter-toolbar :action="route('company.expense-categories.index')" searchPlaceholder="Search category name..." :resetUrl="route('company.expense-categories.index')">
        <select name="active" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All Status</option>
            <option value="1" @selected(request('active') === '1')>Active</option>
            <option value="0" @selected(request('active') === '0')>Inactive</option>
        </select>
    </x-erp.filter-toolbar>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-white/[0.02]">
                <tr>
                    <th class="px-5 py-3 w-16 text-center">S.No</th>
                    <th class="px-5 py-3">Category Name</th>
                    <th class="px-5 py-3 text-center">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($categories as $cat)
                    <tr>
                        <td class="px-5 py-3 text-center text-xs text-gray-500">{{ ($categories->firstItem() ?? 0) + $loop->index }}</td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('company.expense-categories.update', $cat) }}" class="flex items-center gap-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="is_active" value="{{ $cat->is_active ? '1' : '0' }}" />
                                <input type="text" name="name" value="{{ $cat->name }}" required class="h-8 rounded-lg border border-gray-200 bg-transparent px-2.5 text-sm font-medium focus:border-brand-500 dark:border-gray-700" />
                                <button type="submit" class="text-xs text-brand-500 hover:underline">Save</button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <form method="POST" action="{{ route('company.expense-categories.toggle-status', $cat) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $cat->is_active ? 'bg-success-50 text-success-700' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $cat->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <x-erp.action-buttons
                                :deleteUrl="route('company.expense-categories.destroy', $cat)"
                                :deleteConfirm="'Delete category ' . $cat->name . '?'"
                            />
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No expense categories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $categories->links() }}</div>
</div>
@endsection
