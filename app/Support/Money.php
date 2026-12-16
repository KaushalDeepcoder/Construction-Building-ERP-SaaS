<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Currency;
use App\Services\CurrencyService;

class Money
{
    public static function format(float|int|string|null $amount, ?string $currencyCode = null, ?Company $company = null): string
    {
        return app(CurrencyService::class)->format($amount, $currencyCode, $company);
    }

    public static function symbol(?string $currencyCode): string
    {
        $code = strtoupper(trim((string) $currencyCode));
        if ($code === '') {
            return '$';
        }

        return (string) (Currency::query()->where('code', $code)->value('symbol') ?: $code);
    }
}
