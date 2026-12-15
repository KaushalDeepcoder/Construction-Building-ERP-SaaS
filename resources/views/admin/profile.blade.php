@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold">Super Admin Profile</h1>

    @if (session('status'))
        <div class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Name *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />@error('name')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror</div>
            <div><label class="mb-1 block text-sm font-medium">Email *</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" />@error('email')<p class="mt-1 text-xs text-error-500">{{ $message }}</p>@enderror</div>
            <div><label class="mb-1 block text-sm font-medium">Phone</label><input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Profile Photo</label><input type="file" name="avatar" accept="image/*" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-1.5 text-sm dark:border-gray-700" /></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white">Save Profile</button></div>
    </form>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        <h2 class="text-base font-semibold">Change Password</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><label class="mb-1 block text-sm font-medium">Current Password *</label><input type="password" name="current_password" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">New Password *</label><input type="password" name="password" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Confirm Password *</label><input type="password" name="password_confirmation" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-gray-800 px-5 py-2 text-sm font-medium text-white dark:bg-gray-700">Update Password</button></div>
    </form>
</div>
@endsection
