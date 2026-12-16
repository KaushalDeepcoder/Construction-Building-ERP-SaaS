@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Edit Site: {{ $site->name }}</h1>
        <a href="{{ route('company.sites.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back</a>
    </div>
    <form method="POST" action="{{ route('company.sites.update', $site) }}" class="space-y-4">
        @csrf @method('PUT')
        @include('company.sites._form', ['site' => $site])
    </form>
</div>
@endsection
