@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Add Site</h1>
        <a href="{{ route('company.sites.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back</a>
    </div>
    @error('limit')
        <div class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $message }}</div>
    @enderror
    <form method="POST" action="{{ route('company.sites.store') }}" class="space-y-4">
        @csrf
        @include('company.sites._form')
    </form>
</div>
@endsection
