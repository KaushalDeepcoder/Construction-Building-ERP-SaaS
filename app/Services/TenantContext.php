<?php

namespace App\Services;

use App\Models\Tenant;

/**
 * Holds the active tenant context for the current request, job, or command.
 */
class TenantContext
{
    private ?int $tenantId = null;

    private ?Tenant $tenant = null;

    private bool $bypassed = false;

    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->tenantId = $tenant?->id;
    }

    public function setTenantId(?int $tenantId): void
    {
        if ($this->tenantId !== $tenantId) {
            $this->tenant = null;
        }

        $this->tenantId = $tenantId;
    }

    public function getTenantId(): ?int
    {
        return $this->bypassed ? null : $this->tenantId;
    }

    public function getTenant(): ?Tenant
    {
        if ($this->bypassed || $this->tenantId === null) {
            return null;
        }

        if ($this->tenant === null) {
            $this->tenant = Tenant::query()->find($this->tenantId);
        }

        return $this->tenant;
    }

    public function hasTenant(): bool
    {
        return $this->getTenantId() !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->tenant = null;
        $this->bypassed = false;
    }

    /**
     * Temporarily execute a callback without active tenant scoping.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withoutTenant(callable $callback): mixed
    {
        $previous = $this->bypassed;
        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->bypassed = $previous;
        }
    }
}
