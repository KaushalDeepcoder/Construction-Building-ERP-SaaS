<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TenantStorageService
{
    public function __construct(private readonly PlanLimitService $limitService) {}

    public function store(Tenant $tenant, UploadedFile $file, string $folder, string $disk = 'local'): string
    {
        $size = (int) $file->getSize();

        if (! $this->limitService->canUseStorage($tenant, $size)) {
            throw ValidationException::withMessages([
                'file' => 'Storage limit exceeded for your current subscription plan.',
            ]);
        }

        $safeFolder = trim(str_replace('..', '', $folder), '/');

        return $file->store("tenants/{$tenant->uuid}/{$safeFolder}", $disk);
    }

    public function belongsToTenant(Tenant $tenant, string $path): bool
    {
        $normalized = ltrim(str_replace('..', '', $path), '/');

        return str_starts_with($normalized, "tenants/{$tenant->uuid}/");
    }

    public function deleteIfOwned(Tenant $tenant, ?string $path, string $disk = 'local'): void
    {
        if (! $path || ! $this->belongsToTenant($tenant, $path)) {
            return;
        }

        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
