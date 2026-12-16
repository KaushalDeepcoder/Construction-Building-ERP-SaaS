<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'code',
        'email',
        'phone',
        'website',
        'tagline',
        'header_text',
        'address',
        'tin_number',
        'vat_number',
        'vat_percent',
        'default_currency_code',
        'timezone',
        'date_format',
        'bank_name',
        'bank_account_name',
        'account_number',
        'bank_branch',
        'logo_path',
        'primary_color',
        'status',
        'is_default',
        'quotation_api_sites',
    ];

    protected function casts(): array
    {
        return [
            'vat_percent' => 'decimal:2',
            'is_default' => 'boolean',
            'quotation_api_sites' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot(['tenant_id', 'role_id', 'status', 'is_default'])
            ->withTimestamps();
    }

    public function domains(): BelongsToMany
    {
        return $this->belongsToMany(Domain::class, 'company_domain')
            ->withPivot(['is_primary', 'status'])
            ->withTimestamps();
    }

    public function settings(): HasMany
    {
        return $this->hasMany(CompanySetting::class);
    }

    public function companyCurrencies(): HasMany
    {
        return $this->hasMany(CompanyCurrency::class);
    }

    public function enabledCurrencies(): BelongsToMany
    {
        return $this->belongsToMany(Currency::class, 'company_currencies')
            ->wherePivot('is_active', true)
            ->withPivot(['tenant_id', 'exchange_rate', 'is_default', 'is_active'])
            ->withTimestamps();
    }

    public function getSetting(string $key, mixed $default = null, string $group = 'general'): mixed
    {
        $setting = $this->settings()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'integer' => (int) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $setting->value, true),
            default => $setting->value,
        };
    }

    public function setSetting(string $key, mixed $value, string $group = 'general', string $type = 'string'): CompanySetting
    {
        $storedValue = $type === 'json'
            ? json_encode($value)
            : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        return CompanySetting::updateOrCreate(
            [
                'tenant_id' => $this->tenant_id,
                'company_id' => $this->id,
                'group' => $group,
                'key' => $key,
            ],
            [
                'value' => $storedValue,
                'type' => $type,
            ]
        );
    }
}
