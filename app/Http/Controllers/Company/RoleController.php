<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(TenantContext $context): View
    {
        $roles = Role::query()
            ->where('tenant_id', $context->getTenantId())
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get();

        $permissions = Permission::query()->where('scope', 'tenant')->orderBy('module')->orderBy('action')->get();

        return view('company.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name']);
        $request->merge(['slug' => $slug]);
        $request->validate([
            'slug' => [Rule::unique('roles', 'slug')->where('tenant_id', $tenantId)],
        ]);

        DB::transaction(function () use ($tenantId, $validated, $slug): void {
            $role = Role::create([
                'tenant_id' => $tenantId,
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_system' => false,
            ]);

            if (! empty($validated['permissions'])) {
                $syncData = collect($validated['permissions'])->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all();
                $role->permissions()->sync($syncData);
            }
        });

        return back()->with('status', 'Role created successfully.');
    }

    public function destroy(Role $role, TenantContext $context): RedirectResponse
    {
        abort_if($role->tenant_id !== $context->getTenantId(), 404);

        if ($role->is_system) {
            return back()->withErrors(['role' => 'System roles cannot be deleted.']);
        }

        $role->delete();

        return back()->with('status', 'Role deleted.');
    }
}
