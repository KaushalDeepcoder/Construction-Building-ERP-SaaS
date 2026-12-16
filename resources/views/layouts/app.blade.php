<!DOCTYPE html>
<html lang="en" dir="ltr" class="h-full bg-gray-50 dark:bg-gray-900">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-date-format" content="{{ \App\Support\DateFormat::current() }}">

    @include('layouts.head-meta')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $brandColor = app(\App\Services\CompanyContext::class)->getCompany()?->primary_color
            ?? app(\App\Services\TenantContext::class)->getTenant()?->primary_color;
    @endphp
    @if ($brandColor && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $brandColor))
        <style>
            :root {
                --color-brand-25: color-mix(in srgb, {{ $brandColor }} 6%, white);
                --color-brand-50: color-mix(in srgb, {{ $brandColor }} 12%, white);
                --color-brand-100: color-mix(in srgb, {{ $brandColor }} 20%, white);
                --color-brand-200: color-mix(in srgb, {{ $brandColor }} 35%, white);
                --color-brand-300: color-mix(in srgb, {{ $brandColor }} 55%, white);
                --color-brand-400: color-mix(in srgb, {{ $brandColor }} 78%, white);
                --color-brand-500: {{ $brandColor }};
                --color-brand-600: color-mix(in srgb, {{ $brandColor }} 85%, black);
                --color-brand-700: color-mix(in srgb, {{ $brandColor }} 70%, black);
                --color-brand-800: color-mix(in srgb, {{ $brandColor }} 55%, black);
                --color-brand-900: color-mix(in srgb, {{ $brandColor }} 42%, black);
                --color-brand-950: color-mix(in srgb, {{ $brandColor }} 25%, black);
            }
        </style>
    @endif
</head>

<body>
    <div class="min-h-screen xl:flex sidebar-expanded" x-data :class="{ 'sidebar-expanded': $store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen }">
        @include('layouts.backdrop')
        @include('layouts.sidebar')

        <div class="flex-1 min-w-0 ml-0 ltr:xl:ml-[90px] rtl:xl:ml-0 rtl:xl:mr-[90px] [.sidebar-expanded_&]:ltr:xl:ml-[290px] [.sidebar-expanded_&]:rtl:xl:ml-0 [.sidebar-expanded_&]:rtl:xl:mr-[290px] transition-all duration-300 ease-in-out">
            @include('layouts.app-header')
            <div class="w-full p-4 md:p-5">
                @yield('content')
            </div>
        </div>
    </div>
</body>

@stack('scripts')

</html>
