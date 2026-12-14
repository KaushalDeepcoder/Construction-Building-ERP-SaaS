<?php

namespace App\Services;

use App\Models\Company;

/**
 * Holds the active company context within the current tenant for the request, job, or command.
 */
class CompanyContext
{
    private ?int $companyId = null;

    private ?Company $company = null;

    private bool $bypassed = false;

    public function setCompany(?Company $company): void
    {
        $this->company = $company;
        $this->companyId = $company?->id;
    }

    public function setCompanyId(?int $companyId): void
    {
        if ($this->companyId !== $companyId) {
            $this->company = null;
        }

        $this->companyId = $companyId;
    }

    public function getCompanyId(): ?int
    {
        return $this->bypassed ? null : $this->companyId;
    }

    public function getCompany(): ?Company
    {
        if ($this->bypassed || $this->companyId === null) {
            return null;
        }

        if ($this->company === null) {
            $this->company = Company::query()->find($this->companyId);
        }

        return $this->company;
    }

    public function hasCompany(): bool
    {
        return $this->getCompanyId() !== null;
    }

    public function clear(): void
    {
        $this->companyId = null;
        $this->company = null;
        $this->bypassed = false;
    }

    /**
     * Temporarily execute a callback without active company scoping.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withoutCompany(callable $callback): mixed
    {
        $previous = $this->bypassed;
        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->bypassed = $previous;
        }
    }

    /**
     * Execute a callback under a specific company context, restoring the previous context afterward.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(int $companyId, callable $callback): mixed
    {
        $prevId = $this->companyId;
        $prevCompany = $this->company;
        $prevBypass = $this->bypassed;

        $this->bypassed = false;
        $this->setCompanyId($companyId);

        try {
            return $callback();
        } finally {
            $this->companyId = $prevId;
            $this->company = $prevCompany;
            $this->bypassed = $prevBypass;
        }
    }
}
