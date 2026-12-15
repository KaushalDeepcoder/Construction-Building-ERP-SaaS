<!DOCTYPE html>
<html lang="en" dir="ltr" class="h-full bg-gray-50 dark:bg-gray-900">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts.head-meta')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body x-data>
    @yield('content')
</body>

@stack('scripts')

</html>
