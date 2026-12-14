<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('group', $group)->where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function setValue(string $group, string $key, mixed $value, string $type = 'string'): void
    {
        static::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value === null ? null : (string) $value, 'type' => $type]
        );
    }
}
