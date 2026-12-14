<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\Tenant;

class DomainContext
{
    private ?Domain $domain = null;

    private ?string $host = null;

    public function setHost(string $host): void
    {
        $this->host = Domain::normalizeHost($host);
    }

    public function getHost(): ?string
    {
        return $this->host;
    }

    public function setDomain(?Domain $domain): void
    {
        $this->domain = $domain;
    }

    public function getDomain(): ?Domain
    {
        return $this->domain;
    }

    public function hasDomain(): bool
    {
        return $this->domain !== null;
    }

    /**
     * Returns the single tenant mapped to this domain for pre-login branding,
     * or null if the domain hosts multiple companies or no domain is bound.
     */
    public function getSingleBrandingTenant(): ?Tenant
    {
        if (! $this->domain) {
            return null;
        }

        $activeTenants = $this->domain->activeTenants()->take(2)->get();

        return $activeTenants->count() === 1 ? $activeTenants->first() : null;
    }

    public function clear(): void
    {
        $this->domain = null;
        $this->host = null;
    }
}
