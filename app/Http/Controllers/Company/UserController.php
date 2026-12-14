<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\PlanLimitService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        Gate::authorize('viewAny', User::class);

        $tenant = $context->getTenant();
        $query = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_super_admin', false)
            ->with('roles');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('company.users.index', compact('users'));
    }

    public function create(TenantContext $context): View
    {
        Gate::authorize('create', User::class);

        $roles = Role::query()->where('tenant_id', $context->getTenantId())->orderBy('name')->get();

        return view('company.users.create', compact('roles'));
    }

    public function store(Request $request, TenantContext $context, PlanLimitService $limitService): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $tenant = $context->getTenant();
        $limitService->assertCanCreateUser($tenant);
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'role_id' => [
                'nullable',
                Rule::exists('roles', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
        ]);

        DB::transaction(function () use ($validated, $tenantId): void {
            $user = User::create([
                'tenant_id' => $tenantId,
                'is_super_admin' => false,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'],
            ]);

            if (! empty($validated['role_id'])) {
                $user->roles()->attach($validated['role_id'], [
                    'tenant_id' => $tenantId,
                    'created_at' => now(),
                ]);
            }

            $user->tenants()->attach($tenantId, [
                'role_id' => $validated['role_id'] ?? null,
                'status' => $validated['status'],
                'is_default' => true,
            ]);
        });

        return redirect()->route('company.users.index')->with('status', 'User created successfully.');
    }

    public function edit(User $user, TenantContext $context): View
    {
        Gate::authorize('update', $user);

        $roles = Role::query()->where('tenant_id', $context->getTenantId())->orderBy('name')->get();
        $currentRoleId = $user->roles()->first()?->id;

        return view('company.users.edit', compact('user', 'roles', 'currentRoleId'));
    }

    public function update(Request $request, User $user, TenantContext $context): RedirectResponse
    {
        Gate::authorize('update', $user);

        $tenantId = $context->getTenantId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'role_id' => [
                'nullable',
                Rule::exists('roles', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
        ]);

        DB::transaction(function () use ($user, $validated, $tenantId): void {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);

            if (! empty($validated['role_id'])) {
                $user->roles()->sync([
                    $validated['role_id'] => ['tenant_id' => $tenantId, 'created_at' => now()],
                ]);
            } else {
                $user->roles()->detach();
            }
        });

        return redirect()->route('company.users.index')->with('status', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()->route('company.users.index')->with('status', 'User deleted.');
    }
}
