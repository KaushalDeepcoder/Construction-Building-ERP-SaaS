<?php

namespace App\Enums;

enum SalesInvoiceStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Confirmed => 'Confirmed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            self::Confirmed => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Confirmed->value => self::Confirmed->label(),
        ];
    }
}
