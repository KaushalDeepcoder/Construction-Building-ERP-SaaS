<?php

namespace App\Enums;

enum SiteType: string
{
    case Commercial = 'commercial';
    case Industrial = 'industrial';
    case Structural = 'structural';
    case Residential = 'residential';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Commercial => 'Commercial',
            self::Industrial => 'Industrial',
            self::Structural => 'Structural',
            self::Residential => 'Residential',
            self::Maintenance => 'Maintenance',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
