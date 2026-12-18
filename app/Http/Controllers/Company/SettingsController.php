<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\EnableCompanyCurrencyRequest;
use App\Http\Requests\Company\UpdateCompanyCurrencyRateRequest;
use App\Http\Requests\Company\UpdateCompanySettingsRequest;
use App\Models\Company;
use App\Models\Currency;
use App\Models\TenantSetting;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(TenantContext $context, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $tenant = $context->getTenant();
        $company = $this->resolveActiveCompany($tenant->id, $companyContext);

        $settings = TenantSetting::query()
            ->where('group', 'general')
            ->pluck('value', 'key');

        $enabledCurrencies = $currencyService->enabledForCompany($company);
        $enabledCurrencyIds = $enabledCurrencies->pluck('currency_id')->all();
        $availableCurrencies = Currency::query()
            ->where('is_active', true)
            ->whereNotIn('id', $enabledCurrencyIds)
            ->orderBy('code')
            ->get();

        return view('company.settings.index', compact(
            'tenant',
            'company',
            'settings',
            'enabledCurrencies',
            'availableCurrencies'
        ));
    }

    public function update(
        UpdateCompanySettingsRequest $request,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $tenant = $context->getTenant();
        $company = $this->resolveActiveCompany($tenant->id, $companyContext);
        $validated = $request->validated();

        DB::transaction(function () use ($request, $tenant, $company, $validated, $currencyService): void {
            $logoPath = $company->logo_path ?: $tenant->logo_path;

            if ($request->boolean('remove_logo')) {
                if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = null;
            } elseif ($request->hasFile('logo')) {
                if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = $request->file('logo')->store("tenants/{$tenant->uuid}/companies/{$company->id}/logo", 'public');
            }

            $tinNumber = $validated['tin_number'] ?? $validated['tax_number'] ?? $company->tin_number;
            $address = $validated['address'] ?? $validated['address_line_1'] ?? $company->address;

            $company->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'website' => $validated['website'] ?? $company->website,
                'tagline' => $validated['tagline'] ?? $company->tagline,
                'header_text' => $validated['header_text'] ?? $company->header_text,
                'tin_number' => $tinNumber,
                'vat_number' => $validated['vat_number'] ?? $company->vat_number,
                'vat_percent' => $validated['vat_percent'] ?? $company->vat_percent ?? 15.00,
                'address' => $address,
                'bank_name' => $validated['bank_name'] ?? $company->bank_name,
                'bank_account_name' => $validated['bank_account_name'] ?? $company->bank_account_name,
                'account_number' => $validated['account_number'] ?? $company->account_number,
                'bank_branch' => $validated['bank_branch'] ?? $company->bank_branch,
                'primary_color' => $validated['primary_color'] ?? $company->primary_color,
                'logo_path' => $logoPath,
                'timezone' => $validated['timezone'],
                'date_format' => $validated['date_format'],
                'quotation_api_sites' => $request->boolean('quotation_api_sites', (bool) $company->quotation_api_sites),
            ]);

            if (! empty($validated['currency'])) {
                $currencyCode = strtoupper(trim($validated['currency']));
                $currencyModel = Currency::query()->where('code', $currencyCode)->where('is_active', true)->first();
                if ($currencyModel) {
                    $currencyService->enableCurrency($company, $currencyModel->id, 1.0, true);
                }
            } else {
                $currencyService->ensureCompanyHasDefaultCurrency($company);
            }

            // Only sync tenant-level profile when updating the tenant's default company
            if ($company->is_default) {
                $tenant->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'tax_number' => $tinNumber,
                    'address_line_1' => $validated['address_line_1'] ?? $address,
                    'address_line_2' => $validated['address_line_2'] ?? $tenant->address_line_2,
                    'city' => $validated['city'] ?? $tenant->city,
                    'state' => $validated['state'] ?? $tenant->state,
                    'country' => $validated['country'] ?? $tenant->country,
                    'postal_code' => $validated['postal_code'] ?? $tenant->postal_code,
                    'primary_color' => $validated['primary_color'] ?? $tenant->primary_color,
                    'logo_path' => $logoPath,
                ]);

                foreach ([
                    'currency' => $company->fresh()->default_currency_code ?? 'USD',
                    'timezone' => $validated['timezone'],
                    'date_format' => $validated['date_format'],
                ] as $key => $value) {
                    TenantSetting::query()->updateOrCreate(
                        ['tenant_id' => $tenant->id, 'group' => 'general', 'key' => $key],
                        ['value' => $value, 'type' => 'string']
                    );
                }
            }
        });

        return back()->with('status', 'Company profile and settings updated successfully.');
    }

    public function enableCurrency(
        EnableCompanyCurrencyRequest $request,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $validated = $request->validated();

        if (! empty($validated['currency_id'])) {
            $currencyId = (int) $validated['currency_id'];
        } else {
            $code = strtoupper(trim((string) $validated['code']));
            $name = trim((string) $validated['name']);
            $symbol = trim((string) ($validated['symbol'] ?? '')) ?: $code;

            $currency = Currency::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'symbol' => $symbol,
                    'decimal_places' => 2,
                    'is_active' => true,
                ]
            );
            $currencyId = $currency->id;
        }

        $currencyService->enableCurrency(
            $company,
            $currencyId,
            isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null,
            (bool) ($validated['is_default'] ?? false)
        );

        return back()->with('status', 'Currency saved for company.');
    }

    public function setDefaultCurrency(
        Currency $currency,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $currencyService->setDefaultCurrency($company, $currency->id);

        return back()->with('status', "Default currency updated to {$currency->code}.");
    }

    public function updateCurrencyRate(
        UpdateCompanyCurrencyRateRequest $request,
        Currency $currency,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $currencyService->updateExchangeRate($company, $currency->id, (float) $request->validated('exchange_rate'));

        return back()->with('status', "Exchange rate updated for {$currency->code}.");
    }

    public function disableCurrency(
        Currency $currency,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService
    ): RedirectResponse {
        $company = $this->resolveActiveCompany($context->getTenantId(), $companyContext);
        $currencyService->disableCurrency($company, $currency->id);

        return back()->with('status', "Currency {$currency->code} removed from enabled currencies.");
    }

    private function resolveActiveCompany(int $tenantId, CompanyContext $companyContext): Company
    {
        $company = $companyContext->getCompany();
        if ($company && (int) $company->tenant_id === $tenantId) {
            return $company;
        }

        return Company::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->firstOrFail();
    }
}
