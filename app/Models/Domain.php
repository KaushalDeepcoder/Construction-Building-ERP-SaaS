<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain',
        'type',
        'verification_token',
        'is_verified',
        'verified_at',
        'ssl_status',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Domain $domain): void {
            $domain->domain = self::normalizeHost($domain->domain);

            if (empty($domain->verification_token)) {
                $domain->verification_token = 'erp-verify-'.Str::random(32);
            }
        });

        static::updating(function (Domain $domain): void {
            $domain->domain = self::normalizeHost($domain->domain);
        });
    }

    public static function normalizeHost(string $host): string
    {
        $clean = strtolower(trim($host));
        $clean = preg_replace('/:\d+$/', '', $clean) ?? $clean;

        return rtrim($clean, '.');
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'domain_tenant')
            ->withPivot(['is_primary', 'status'])
            ->withTimestamps();
    }

    public function activeTenants(): BelongsToMany
    {
        return $this->tenants()
            ->wherePivot('status', 'active')
            ->where('tenants.status', 'active');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_domain')
            ->withPivot(['is_primary', 'status'])
            ->withTimestamps();
    }

    public function activeCompanies(): BelongsToMany
    {
        return $this->companies()
            ->wherePivot('status', 'active')
            ->where('companies.status', 'active');
    }

    public function isUsable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->type === 'custom' && ! $this->is_verified) {
            return false;
        }

        return true;
    }
}
