<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyCurrency;
use App\Models\Currency;
use App\Models\Site;
use App\Models\SiteBudget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CurrencyService
{
    /**
     * Ensure the given company has at least one enabled default currency.
     */
    public function ensureCompanyHasDefaultCurrency(Company $company, string $preferredCode = 'USD'): CompanyCurrency
    {
        $existingDefault = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('is_default', true)
            ->where('is_active', true)
            ->with('currency')
            ->first();

        if ($existingDefault) {
            if ($company->default_currency_code !== $existingDefault->currency?->code) {
                $company->update(['default_currency_code' => $existingDefault->currency?->code]);
            }

            return $existingDefault;
        }

        $preferredCode = strtoupper(trim($preferredCode ?: $company->default_currency_code ?: 'USD'));
        $currency = Currency::query()->where('code', $preferredCode)->where('is_active', true)->first()
            ?? Currency::query()->where('code', 'USD')->first()
            ?? Currency::query()->where('is_active', true)->first();

        if (! $currency) {
            $currency = Currency::create([
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
                'decimal_places' => 2,
                'is_active' => true,
            ]);
        }

        $record = CompanyCurrency::withoutCompanyScope()->updateOrCreate(
            [
                'company_id' => $company->id,
                'currency_id' => $currency->id,
            ],
            [
                'tenant_id' => $company->tenant_id,
                'exchange_rate' => 1.000000,
                'is_default' => true,
                'is_active' => true,
            ]
        );

        $company->update(['default_currency_code' => $currency->code]);

        return $record->load('currency');
    }

    /**
     * @return Collection<int, CompanyCurrency>
     */
    public function enabledForCompany(Company $company): Collection
    {
        $this->ensureCompanyHasDefaultCurrency($company);

        return CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->with('currency')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function enabledCodesForCompany(Company $company): array
    {
        return $this->enabledForCompany($company)
            ->map(fn (CompanyCurrency $cc) => $cc->currency?->code)
            ->filter()
            ->values()
            ->all();
    }

    public function enableCurrency(Company $company, int $currencyId, float $exchangeRate = 1.0, bool $makeDefault = false): CompanyCurrency
    {
        $currency = Currency::query()->where('is_active', true)->findOrFail($currencyId);

        return DB::transaction(function () use ($company, $currency, $exchangeRate, $makeDefault): CompanyCurrency {
            $hasDefault = CompanyCurrency::withoutCompanyScope()
                ->where('company_id', $company->id)
                ->where('is_default', true)
                ->where('is_active', true)
                ->exists();

            $isDefault = $makeDefault || ! $hasDefault;
            $rate = $isDefault ? 1.0 : max(0.000001, $exchangeRate);

            if ($isDefault) {
                CompanyCurrency::withoutCompanyScope()
                    ->where('company_id', $company->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $record = CompanyCurrency::withoutCompanyScope()->updateOrCreate(
                [
                    'company_id' => $company->id,
                    'currency_id' => $currency->id,
                ],
                [
                    'tenant_id' => $company->tenant_id,
                    'exchange_rate' => $rate,
                    'is_default' => $isDefault,
                    'is_active' => true,
                ]
            );

            if ($isDefault) {
                $company->update(['default_currency_code' => $currency->code]);
            }

            return $record->load('currency');
        });
    }

    public function setDefaultCurrency(Company $company, int $currencyId): CompanyCurrency
    {
        $record = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('currency_id', $currencyId)
            ->where('is_active', true)
            ->with('currency')
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'default_currency_id' => 'Default currency must be an enabled currency for this company.',
            ]);
        }

        return DB::transaction(function () use ($company, $record): CompanyCurrency {
            CompanyCurrency::withoutCompanyScope()
                ->where('company_id', $company->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $record->update([
                'is_default' => true,
                'exchange_rate' => 1.000000,
            ]);

            $company->update(['default_currency_code' => $record->currency->code]);

            return $record->fresh('currency');
        });
    }

    public function updateExchangeRate(Company $company, int $currencyId, float $exchangeRate): CompanyCurrency
    {
        $record = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('currency_id', $currencyId)
            ->where('is_active', true)
            ->firstOrFail();

        if ($record->is_default) {
            $exchangeRate = 1.0;
        }

        $record->update(['exchange_rate' => max(0.000001, $exchangeRate)]);

        return $record->fresh('currency');
    }

    public function disableCurrency(Company $company, int $currencyId): void
    {
        $record = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('currency_id', $currencyId)
            ->with('currency')
            ->firstOrFail();

        if ($record->is_default) {
            throw ValidationException::withMessages([
                'currency' => 'Cannot disable the default company currency. Select another default currency first.',
            ]);
        }

        $code = $record->currency?->code;
        if ($code && $this->isCurrencyInUse($company, $code)) {
            throw ValidationException::withMessages([
                'currency' => "Currency {$code} cannot be disabled because it is already used by existing site budgets or financial records.",
            ]);
        }

        $record->update(['is_active' => false]);
    }

    public function isCurrencyInUse(Company $company, string $currencyCode): bool
    {
        $usedInSites = Site::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('budget_currency_code', $currencyCode)
            ->exists();

        if ($usedInSites) {
            return true;
        }

        return SiteBudget::query()
            ->whereHas('site', fn ($q) => $q->withoutCompanyScope()->where('company_id', $company->id))
            ->where('currency_code', $currencyCode)
            ->exists();
    }

    public function rateFor(Company $company, ?string $currencyCode): float
    {
        $code = strtoupper(trim((string) $currencyCode));
        if ($code === '') {
            return 1.0;
        }

        $record = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereHas('currency', fn ($q) => $q->where('code', $code))
            ->first();

        if (! $record) {
            return 1.0;
        }

        return $record->is_default ? 1.0 : (float) $record->exchange_rate;
    }

    public function format(float|int|string|null $amount, ?string $currencyCode = null, ?Company $company = null): string
    {
        $company ??= app(CompanyContext::class)->getCompany();
        $code = strtoupper(trim((string) ($currencyCode ?: $company?->default_currency_code ?: 'USD')));

        $currency = Currency::query()->where('code', $code)->first();
        if (! $currency) {
            return $code.' '.number_format((float) ($amount ?? 0), 2);
        }

        return $currency->formatAmount($amount);
    }
}
