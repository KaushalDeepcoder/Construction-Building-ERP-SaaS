@php
    use App\Models\PlatformSetting;
    use App\Services\CompanyContext;
    use App\Services\DomainContext;
    use App\Services\TenantContext;

    $headUser = auth()->user();
    $platformName = PlatformSetting::getValue('general', 'platform_name', '') ?: config('app.name', 'Construction Building ERP SaaS');
    $platformLogo = PlatformSetting::getValue('general', 'platform_logo', '');

    if ($headUser && method_exists($headUser, 'isSuperAdmin') && $headUser->isSuperAdmin()) {
        $brandName = $platformName;
        $brandLogo = $platformLogo;
    } elseif ($headUser) {
        $activeCompany = app(CompanyContext::class)->getCompany();
        $activeTenant = app(TenantContext::class)->getTenant();
        $brandName = $activeCompany?->name ?: ($activeTenant?->name ?: $platformName);
        $brandLogo = $activeCompany?->logo_path ?: ($activeTenant?->logo_path ?: $platformLogo);
    } else {
        $domain = app(DomainContext::class)->getDomain();
        $domainCompany = $domain?->activeCompanies()->first();
        $domainTenant = $domain?->tenants()->first();
        $brandName = $domainCompany?->name ?: ($domainTenant?->name ?: $platformName);
        $brandLogo = $domainCompany?->logo_path ?: ($domainTenant?->logo_path ?: $platformLogo);
    }

    $pageMeta = config('page-meta.' . str_replace('.', '\.', '/' . trim(request()->path(), '/')));
    $pageTitle = $pageMeta['title'] ?? ($title ?? null);
    $metaTitle = $pageTitle ? ($pageTitle . ' | ' . $brandName) : $brandName;
    $metaDescription = $pageMeta['description'] ?? ($brandName . ($pageTitle ? ' - ' . $pageTitle : ''));
    $faviconUrl = $brandLogo ? asset('storage/' . $brandLogo) : asset('assets/images/logo/logo-icon.svg');
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="icon" href="{{ $faviconUrl }}">
<link rel="shortcut icon" href="{{ $faviconUrl }}">
