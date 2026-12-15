<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'is_super_admin',
        'name',
        'email',
        'phone',
        'avatar_path',
        'status',
        'password',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot(['role_id', 'status', 'is_default'])
            ->withTimestamps();
    }

    public function activeTenants(): BelongsToMany
    {
        return $this->tenants()
            ->wherePivot('status', 'active')
            ->where('tenants.status', '!=', 'deactivated');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->withPivot(['tenant_id', 'role_id', 'status', 'is_default'])
            ->withTimestamps();
    }

    public function activeCompanies(?int $tenantId = null): BelongsToMany
    {
        $query = $this->companies()
            ->wherePivot('status', 'active')
            ->where('companies.status', 'active');

        if ($tenantId !== null) {
            $query->where('companies.tenant_id', $tenantId);
        }

        return $query;
    }

    public function belongsToCompany(int $companyId): bool
    {
        return $this->activeCompanies()->where('companies.id', $companyId)->exists();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['tenant_id', 'company_id', 'created_at']);
    }

    public function assignedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'site_user')
            ->withPivot(['tenant_id', 'company_id'])
            ->withTimestamps();
    }

    public function assignedWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_user')
            ->withPivot(['tenant_id', 'company_id'])
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin && $this->tenant_id === null;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasRole(string|array $slug, ?Company $company = null): bool
    {
        return app(\App\Services\Authorization\PermissionService::class)->hasRole($this, $slug, $company);
    }

    public function hasPermission(string $permissionSlug, ?Company $company = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return app(\App\Services\Authorization\PermissionService::class)->hasPermission($this, $permissionSlug, $company);
    }

    public function hasAnyPermission(array $permissionSlugs, ?Company $company = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return app(\App\Services\Authorization\PermissionService::class)->hasAnyPermission($this, $permissionSlugs, $company);
    }

    public function effectivePermissions(?Company $company = null): \Illuminate\Support\Collection
    {
        return app(\App\Services\Authorization\PermissionService::class)->getEffectivePermissions($this, $company);
    }
}
