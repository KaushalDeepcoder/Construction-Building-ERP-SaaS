@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Edit Product: {{ $product->name }}</h1>
        <a href="{{ route('company.products.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back</a>
    </div>
    <form method="POST" action="{{ route('company.products.update', $product) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')
        @include('company.products._form', ['product' => $product])
    </form>
</div>
@endsection
