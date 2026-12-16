@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Add Invoice</h1>
        <a href="{{ route('company.invoices.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('company.invoices.store') }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        @include('company.invoices._form', ['invoice' => null, 'submitLabel' => 'Create Invoice'])
    </form>
</div>
@endsection
