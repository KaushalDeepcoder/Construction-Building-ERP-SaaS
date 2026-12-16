@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Edit Customer: {{ $customer->name }}</h1>
        <a href="{{ route('company.customers.index') }}" class="text-sm text-gray-500">&larr; Back</a>
    </div>
    <form method="POST" action="{{ route('company.customers.update', $customer) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        @include('company.customers._form', ['customer' => $customer])
    </form>
</div>
@endsection
