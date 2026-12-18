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

    public function enableCurrency(Company $company, int $currencyId, ?float $exchangeRate = null, bool $makeDefault = false): CompanyCurrency
    {
        $currency = Currency::query()->where('is_active', true)->findOrFail($currencyId);
        if ($exchangeRate !== null && (! is_finite($exchangeRate) || $exchangeRate <= 0)) {
            throw ValidationException::withMessages(['exchange_rate' => 'Exchange rate must be greater than zero.']);
        }

        return DB::transaction(function () use ($company, $currency, $exchangeRate, $makeDefault): CompanyCurrency {
            $hasDefault = CompanyCurrency::withoutCompanyScope()
                ->where('company_id', $company->id)
                ->where('is_default', true)
                ->where('is_active', true)
                ->exists();

            $currentDefaultCurrencyId = CompanyCurrency::withoutCompanyScope()
                ->where('company_id', $company->id)
                ->where('is_default', true)
                ->where('is_active', true)
                ->value('currency_id');
            if ($makeDefault && $hasDefault && (int) $currentDefaultCurrencyId !== (int) $currency->id && $exchangeRate === null) {
                throw ValidationException::withMessages(['exchange_rate' => 'Enter the selected currency rate against the current company base currency before changing the default.']);
            }

            $isDefault = $makeDefault || ! $hasDefault;
            $exchangeRate ??= 1.0;
            $rate = $isDefault ? 1.0 : $exchangeRate;

            if ($isDefault) {
                $activeCurrencies = CompanyCurrency::withoutCompanyScope()
                    ->where('company_id', $company->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get();

                $currentDefault = $activeCurrencies->firstWhere('is_default', true);
                $isChangingBase = $hasDefault && $makeDefault
                    && $currentDefault
                    && (int) $currentDefault->currency_id !== (int) $currency->id;
                if ($isChangingBase) {
                    foreach ($activeCurrencies as $activeCurrency) {
                        if ((int) $activeCurrency->currency_id === $currency->id) {
                            continue;
                        }
                        $activeCurrency->update([
                            'is_default' => false,
                            'exchange_rate' => round((float) $activeCurrency->exchange_rate / $exchangeRate, 6),
                        ]);
                    }
                } else {
                    CompanyCurrency::withoutCompanyScope()
                        ->where('company_id', $company->id)
                        ->where('is_default', true)
                        ->update(['is_default' => false]);
                }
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
            $activeCurrencies = CompanyCurrency::withoutCompanyScope()
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            $target = $activeCurrencies->firstWhere('id', $record->id);
            if (! $target) {
                throw ValidationException::withMessages(['default_currency_id' => 'Default currency must remain enabled for this company.']);
            }

            $newBaseRate = (float) $target->exchange_rate;
            if ($newBaseRate <= 0) {
                throw ValidationException::withMessages(['default_currency_id' => 'The selected currency has an invalid exchange rate.']);
            }

            foreach ($activeCurrencies as $currency) {
                $isTarget = (int) $currency->id === (int) $target->id;
                $rebasedRate = $isTarget
                    ? 1.0
                    : round((float) $currency->exchange_rate / $newBaseRate, 6);
                $currency->update([
                    'is_default' => $isTarget,
                    'exchange_rate' => $rebasedRate,
                ]);
            }

            $company->update(['default_currency_code' => $record->currency->code]);

            return $record->fresh('currency');
        });
    }

    public function updateExchangeRate(Company $company, int $currencyId, float $exchangeRate): CompanyCurrency
    {
        if (! is_finite($exchangeRate) || $exchangeRate <= 0) {
            throw ValidationException::withMessages(['exchange_rate' => 'Exchange rate must be greater than zero.']);
        }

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
        return $this->transactionRateFor($company, (string) $currencyCode);
    }

    /** Rate direction: base currency units for one transaction currency unit. */
    public function transactionRateFor(Company $company, string $currencyCode, ?float $override = null): float
    {
        $code = strtoupper(trim($currencyCode));
        if ($code === '') {
            throw ValidationException::withMessages(['currency' => 'A transaction currency is required.']);
        }
        $record = CompanyCurrency::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereHas('currency', fn ($q) => $q->where('code', $code)->where('is_active', true))
            ->first();

        if (! $record) {
            throw ValidationException::withMessages(['currency' => "Currency {$code} is not enabled for this company."]);
        }

        if ($record->is_default) {
            if ($override !== null && abs($override - 1.0) > 0.000001) {
                throw ValidationException::withMessages(['exchange_rate' => 'The default currency exchange rate must be 1.']);
            }

            return 1.0;
        }

        $rate = $override ?? (float) $record->exchange_rate;
        if (! is_finite($rate) || $rate <= 0) {
            throw ValidationException::withMessages(['exchange_rate' => "A positive exchange rate is required for {$code}."]);
        }

        return round($rate, 6);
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
