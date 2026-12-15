@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-erp.page-header title="My Profile" subtitle="Update your personal profile details and photo." />

    <x-erp.alert-banner />

    <form method="POST" action="{{ route('company.profile.update') }}" enctype="multipart/form-data" class="erp-card space-y-4">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                @if ($user->avatar_path)
                    <img id="user-avatar-preview" src="{{ asset('storage/' . $user->avatar_path) }}" alt="{{ $user->name }}" class="h-full w-full object-cover" />
                @else
                    <img id="user-avatar-preview" src="" alt="" class="hidden h-full w-full object-cover" />
                    <span class="text-sm font-semibold text-gray-400">{{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}</span>
                @endif
            </div>
            <div class="flex-1">
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Profile Photo (JPG, PNG, WEBP, max 2MB)</label>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-image-preview="#user-avatar-preview" class="erp-input pt-2" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="erp-input" />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Email *</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="erp-input" />
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="erp-input" />
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="erp-btn-primary">Save Profile</button>
        </div>
    </form>

    @if (auth()->user()?->hasRole(['company-admin', 'tenant_admin']))
        <form method="POST" action="{{ route('password.update') }}" class="erp-card space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Change Password</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Current Password *</label>
                    <input type="password" name="current_password" required class="erp-input" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">New Password *</label>
                    <input type="password" name="password" required class="erp-input" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Confirm Password *</label>
                    <input type="password" name="password_confirmation" required class="erp-input" />
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-gray-900 px-5 py-2 text-sm font-medium text-white hover:bg-gray-800 dark:bg-gray-700">Update Password</button>
            </div>
        </form>
    @endif
</div>
@endsection
