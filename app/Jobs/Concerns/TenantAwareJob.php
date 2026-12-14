<?php

namespace App\Jobs\Concerns;

use App\Services\TenantContext;

/**
 * Ensures queued jobs restore and clear TenantContext safely.
 */
trait TenantAwareJob
{
    public ?int $tenantId = null;

    protected function setTenantContext(int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    protected function runInTenantContext(callable $callback): mixed
    {
        $context = app(TenantContext::class);

        if ($this->tenantId !== null) {
            $context->setTenantId($this->tenantId);
        }

        try {
            return $callback();
        } finally {
            $context->clear();
        }
    }
}
