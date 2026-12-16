<?php

namespace App\Support;

use App\Services\CompanyContext;
use App\Services\TenantContext;
use Carbon\Carbon;
use DateTimeInterface;
use Throwable;

class DateFormat
{
    public static function current(): string
    {
        $company = app(CompanyContext::class)->getCompany();
        if ($company && ! empty($company->date_format)) {
            return (string) $company->date_format;
        }

        $tenant = app(TenantContext::class)->getTenant();
        if ($tenant) {
            $val = $tenant->settings()->where('key', 'date_format')->value('value');
            if (! empty($val)) {
                return (string) $val;
            }
        }

        return 'Y-m-d';
    }

    public static function format(DateTimeInterface|string|null $date, string $fallback = '-'): string
    {
        if ($date === null || $date === '') {
            return $fallback;
        }

        $format = self::current();

        try {
            if ($date instanceof DateTimeInterface) {
                return Carbon::instance($date)->format($format);
            }

            return Carbon::parse((string) $date)->format($format);
        } catch (Throwable) {
            return $fallback;
        }
    }
}
