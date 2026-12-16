@php
    $headerUser = auth()->user();
    $headerIsSuperAdmin = $headerUser && method_exists($headerUser, 'isSuperAdmin') && $headerUser->isSuperAdmin();
    $headerPlatformLogo = \App\Models\PlatformSetting::getValue('general', 'platform_logo', '');
    $headerPlatformName = \App\Models\PlatformSetting::getValue('general', 'platform_name', '');

    if ($headerIsSuperAdmin) {
        $headerBrandLogo = $headerPlatformLogo;
        $headerBrandName = $headerPlatformName ?: config('app.name', 'Construction ERP');
        $headerHomeUrl = route('admin.dashboard');
    } else {
        $headerCompany = app(\App\Services\CompanyContext::class)->getCompany();
        $headerTenant = app(\App\Services\TenantContext::class)->getTenant();
        $headerBrandLogo = $headerCompany?->logo_path ?: ($headerTenant?->logo_path ?: $headerPlatformLogo);
        $headerBrandName = $headerCompany?->name ?: ($headerTenant?->name ?: ($headerPlatformName ?: config('app.name', 'Construction ERP')));
        $headerHomeUrl = url('/');
    }
@endphp
<header
    class="sticky top-0 z-50 flex w-full shrink-0 border-gray-200 bg-white xl:border-b dark:border-gray-800 dark:bg-gray-900"
    x-data="{
        isApplicationMenuOpen: false,
        toggleApplicationMenu() {
            this.isApplicationMenuOpen = !this.isApplicationMenuOpen;
        }
    }">
    <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">
        <!-- Left side content -->
        <div
            class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-4 dark:border-gray-800">

            <!-- Desktop sidebar toggle (xl and up) -->
            <x-ui.button variant="outline" size="icon" class="hidden text-gray-500 xl:inline-flex lg:size-11 dark:text-gray-400"
                aria-label="{{ __('header.toggleSidebar') }}" @click.stop="$store.sidebar.toggleExpanded()">
                <x-svg.menu-two class="size-auto! rtl:-scale-x-100" />
            </x-ui.button>

            <!-- Mobile sidebar toggle (below xl) -->
            <x-ui.button variant="outline" size="icon" class="text-gray-500 xl:hidden lg:size-11 dark:text-gray-400"
                aria-label="{{ __('header.toggleSidebar') }}" @click.stop="$store.sidebar.toggleMobileOpen()">
                <x-svg.x x-show="$store.sidebar.isMobileOpen" class="size-6" />
                <x-svg.menu-two x-show="!$store.sidebar.isMobileOpen" class="size-auto! rtl:-scale-x-100" />
            </x-ui.button>

            <!-- Logo (mobile only) -->
            <a href="{{ $headerHomeUrl }}" class="xl:hidden flex items-center gap-2 min-w-0">
                @if ($headerBrandLogo)
                    <img class="h-8 w-auto max-w-[140px] rounded object-contain shrink-0" src="{{ asset('storage/' . $headerBrandLogo) }}" alt="{{ $headerBrandName }}" />
                    <span class="truncate text-base font-bold text-gray-900 dark:text-white">{{ $headerBrandName }}</span>
                @elseif ($headerBrandName)
                    <img class="h-8 w-8 shrink-0" src="/assets/images/logo/logo-icon.svg" alt="{{ $headerBrandName }}" width="32" height="32" />
                    <span class="truncate text-base font-bold text-gray-900 dark:text-white">{{ $headerBrandName }}</span>
                @else
                    <img width="154" height="32" class="dark:hidden" src="/assets/images/logo/logo.svg" alt="Logo" />
                    <img width="154" height="32" class="hidden dark:block" src="/assets/images/logo/logo-dark.svg" alt="Logo" />
                @endif
            </a>

            <!-- Application menu toggle (mobile only) -->
            <x-ui.button variant="ghost" size="icon" aria-label="Toggle application menu"
                class="text-gray-700 xl:hidden dark:text-gray-400" @click="toggleApplicationMenu()">
                <x-svg.horizontal-dots />
            </x-ui.button>

            <!-- Breadcrumb (desktop) -->
            @php
                $headerRouteName = request()->route()?->getName() ?? '';
                $headerHomeUrl = str_starts_with($headerRouteName, 'admin.') ? route('admin.dashboard') : route('company.dashboard');
                $headerCrumbs = [['label' => 'Dashboard', 'url' => $headerHomeUrl]];
                $headerParts = explode('.', $headerRouteName);
                if (count($headerParts) >= 2 && $headerParts[1] !== 'dashboard') {
                    $res = $headerParts[1];
                    $act = $headerParts[2] ?? 'index';
                    $resLabel = match ($res) {
                        'sites' => 'Sites / Projects',
                        'site-budgets' => 'Site Budgets',
                        'customer-payments' => 'Customer Payments',
                        'supplier-payments' => 'Supplier Payments',
                        'cash-in-hand' => 'Cash In-hand',
                        'bank-accounts' => 'Bank Accounts',
                        'bank-statements' => 'Bank Statements',
                        'expense-categories' => 'Expense Categories',
                        'settings' => 'Company Settings',
                        default => ucwords(str_replace('-', ' ', $res)),
                    };
                    $idxRoute = $headerParts[0] . '.' . $res . '.index';
                    $resUrl = \Illuminate\Support\Facades\Route::has($idxRoute) ? route($idxRoute) : null;
                    $headerCrumbs[] = ['label' => $resLabel, 'url' => $act === 'index' ? null : $resUrl];

                    if ($act !== 'index') {
                        $actLabel = match ($act) {
                            'create' => 'Add New',
                            'edit' => 'Edit',
                            'show' => 'Details',
                            'customers' => 'Customers',
                            'suppliers' => 'Suppliers',
                            default => ucwords(str_replace('-', ' ', $act)),
                        };
                        $headerCrumbs[] = ['label' => $actLabel, 'url' => null];
                    }
                }
            @endphp
            <nav aria-label="Breadcrumb" class="hidden xl:flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
                @foreach ($headerCrumbs as $idx => $crumb)
                    @if ($idx > 0)
                        <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    @endif
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="font-medium text-gray-600 transition hover:text-brand-600 dark:text-gray-300">{{ $crumb['label'] }}</a>
                    @else
                        <span class="{{ $loop->last ? 'font-semibold text-gray-800 dark:text-white/90' : '' }}">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        </div>

        <!-- Right side content -->
        <div :class="isApplicationMenuOpen ? 'flex' : 'hidden'"
            class="w-full items-center justify-between gap-4 px-5 py-4 shadow-theme-md xl:flex xl:justify-end xl:px-0 xl:shadow-none">
            <div class="2xsm:gap-3 flex items-center gap-2">
                <!-- Theme toggler -->
                <x-ui.button variant="outline" size="icon-lg" class="relative" aria-label="Toggle theme" @click="$store.theme.toggle()">
                    <x-svg.sun x-show="$store.theme.resolvedTheme === 'dark'" />
                    <x-svg.moon x-show="$store.theme.resolvedTheme !== 'dark'" />
                </x-ui.button>

                <x-header.notification-dropdown />
            </div>
            <x-header.user-dropdown />
        </div>
    </div>
</header>
