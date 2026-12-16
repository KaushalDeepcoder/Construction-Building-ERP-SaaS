@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Edit Purchase #{{ $purchase->reference_no }}</h1>
        <a href="{{ route('company.purchases.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('company.purchases.update', $purchase) }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf @method('PUT')
        @include('company.purchases._form', ['purchase' => $purchase, 'submitLabel' => 'Update Purchase'])
    </form>
</div>
@endsection
