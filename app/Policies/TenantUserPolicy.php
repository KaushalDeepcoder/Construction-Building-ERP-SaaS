<?php

namespace App\Policies;

use App\Models\User;

class TenantUserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return ! $authUser->isSuperAdmin() && $authUser->tenant_id !== null;
    }

    public function view(User $authUser, User $targetUser): bool
    {
        return ! $targetUser->isSuperAdmin()
            && $authUser->tenant_id !== null
            && $authUser->tenant_id === $targetUser->tenant_id;
    }

    public function create(User $authUser): bool
    {
        return ! $authUser->isSuperAdmin() && $authUser->tenant_id !== null;
    }

    public function update(User $authUser, User $targetUser): bool
    {
        return ! $targetUser->isSuperAdmin()
            && $authUser->tenant_id !== null
            && $authUser->tenant_id === $targetUser->tenant_id;
    }

    public function delete(User $authUser, User $targetUser): bool
    {
        return $authUser->id !== $targetUser->id
            && ! $targetUser->isSuperAdmin()
            && $authUser->tenant_id !== null
            && $authUser->tenant_id === $targetUser->tenant_id;
    }
}
