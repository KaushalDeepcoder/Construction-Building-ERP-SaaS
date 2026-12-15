@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Add Site</h1><a href="{{ route('company.sites.index') }}" class="text-sm text-gray-500">&larr; Back</a></div>
    @error('limit')<div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('company.sites.store') }}" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div><label class="mb-1 block text-sm font-medium">Site Code *</label><input type="text" name="code" value="{{ old('code') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Site Name *</label><input type="text" name="name" value="{{ old('name') }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Location</label><input type="text" name="location" value="{{ old('location') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>

            <div><label class="mb-1 block text-sm font-medium">Nearby Store / Warehouse</label><select name="nearby_store" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">Select Store</option>@foreach ($warehouses ?? [] as $w)<option value="{{ $w->code }}" @selected(old('nearby_store') === $w->code)>{{ $w->name }} ({{ $w->code }})</option>@endforeach<option value="hardware_store">Hardware Store</option><option value="workshop_store">Workshop Store</option><option value="island">Island Store</option></select></div>
            <div><label class="mb-1 block text-sm font-medium">Customer</label><select name="customer_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">None</option>@foreach ($customers ?? [] as $cust)<option value="{{ $cust->id }}" @selected(old('customer_id') == $cust->id)>{{ $cust->name }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Client Name</label><input type="text" name="client_name" value="{{ old('client_name') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>

            <div><label class="mb-1 block text-sm font-medium">Primary Manager</label><select name="manager_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900"><option value="">None</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected(old('manager_id') == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-sm font-medium">Site Type</label><input type="text" name="type" value="{{ old('type') }}" placeholder="Residential / Commercial" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Work Type</label><input type="text" name="work_type" value="{{ old('work_type') }}" placeholder="Civil / Aluminium / MEP" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>

            <div><label class="mb-1 block text-sm font-medium">Start Date</label><input type="date" name="start_date" value="{{ old('start_date') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Expected End Date</label><input type="date" name="expected_end_date" value="{{ old('expected_end_date') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Estimated Budget *</label><input type="number" step="0.01" name="estimated_budget" value="{{ old('estimated_budget', 0) }}" required class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>

            <div><label class="mb-1 block text-sm font-medium">Contact Person</label><input type="text" name="contact_person" value="{{ old('contact_person') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Contact Email</label><input type="email" name="contact_email" value="{{ old('contact_email') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">Contact Phone</label><input type="text" name="contact_phone" value="{{ old('contact_phone') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>

            <div><label class="mb-1 block text-sm font-medium">Address</label><input type="text" name="address" value="{{ old('address') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">City</label><input type="text" name="city" value="{{ old('city') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div>
            <div><label class="mb-1 block text-sm font-medium">State / Country</label><div class="grid grid-cols-2 gap-2"><input type="text" name="state" placeholder="State" value="{{ old('state') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /><input type="text" name="country" placeholder="Country" value="{{ old('country') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700" /></div></div>

            <div><label class="mb-1 block text-sm font-medium">Status *</label><select name="status" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900">@foreach (['planned', 'active', 'on_hold', 'completed', 'cancelled'] as $st)<option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach</select></div>
        </div>
        <div><label class="mb-1 block text-sm font-medium">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700">{{ old('description') }}</textarea></div>
        <div class="flex justify-end"><button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">Create Site</button></div>
    </form>
</div>
@endsection
