<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Services\TenantProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $query = Tenant::query()->with(['latestSubscription.plan'])->withCount('users');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('admin.tenants.index', compact('tenants'));
    }

    public function create(): View
    {
        return view('admin.tenants.create');
    }

    public function store(Request $request, TenantProvisioningService $provisioning): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['pending', 'active', 'suspended', 'deactivated'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'admin_name' => ['nullable', 'string', 'max:191'],
            'admin_email' => ['nullable', 'email', 'max:191', 'unique:users,email'],
            'admin_password' => ['nullable', 'required_with:admin_email', 'string', 'min:8'],
        ]);

        $tenant = $provisioning->createTenant($validated, $request->user()->id);

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $path = $file->storeAs("tenants/{$tenant->id}/logo", Str::uuid().'.'.$ext, 'public');

            $tenant->update(['logo_path' => $path]);
            $tenant->defaultCompany()->update(['logo_path' => $path]);
        }

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()?->id,
            'event' => 'tenant.created',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->id,
            'new_values' => ['name' => $tenant->name, 'status' => $tenant->status],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('status', 'Company created successfully.');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load([
            'companies',
            'users',
            'subscriptions.plan',
            'invoices' => fn ($q) => $q->latest()->take(10),
            'payments' => fn ($q) => $q->latest()->take(10),
        ]);

        return view('admin.tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant): View
    {
        return view('admin.tenants.edit', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['pending', 'active', 'suspended', 'deactivated'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $oldLogo = $tenant->logo_path;
        $newLogoPath = null;
        $shouldDeleteOld = false;

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $newLogoPath = $file->storeAs("tenants/{$tenant->id}/logo", Str::uuid().'.'.$ext, 'public');
            $validated['logo_path'] = $newLogoPath;
            $shouldDeleteOld = (bool) $oldLogo;
        } elseif ($request->boolean('remove_logo')) {
            $validated['logo_path'] = null;
            $shouldDeleteOld = (bool) $oldLogo;
        }

        unset($validated['logo'], $validated['remove_logo']);

        try {
            DB::transaction(function () use ($tenant, $validated): void {
                $tenant->update($validated);

                $companyUpdate = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'tin_number' => $validated['tax_number'] ?? null,
                    'address' => $validated['address_line_1'] ?? null,
                ];

                if (array_key_exists('logo_path', $validated)) {
                    $companyUpdate['logo_path'] = $validated['logo_path'];
                }

                $tenant->defaultCompany()->update($companyUpdate);
            });
        } catch (\Throwable $e) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            throw $e;
        }

        if ($shouldDeleteOld && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('status', 'Company updated successfully.');
    }

    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'active', 'suspended', 'deactivated'])],
            'suspension_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $tenant->status;
        $tenant->update([
            'status' => $validated['status'],
            'activated_at' => $validated['status'] === 'active' ? ($tenant->activated_at ?? now()) : $tenant->activated_at,
            'suspended_at' => $validated['status'] === 'suspended' ? now() : null,
            'suspension_reason' => $validated['status'] === 'suspended' ? ($validated['suspension_reason'] ?? null) : null,
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()?->id,
            'event' => 'tenant.status_updated',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $validated['status']],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', "Company status updated to {$validated['status']}.");
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->subscriptions()->whereIn('status', ['active', 'trial'])->exists()) {
            return back()->withErrors([
                'tenant' => 'Cannot delete a company with an active or trial subscription. Suspend or deactivate it first.',
            ]);
        }

        if ($tenant->invoices()->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->exists()) {
            return back()->withErrors([
                'tenant' => 'Cannot delete a company with unpaid invoices.',
            ]);
        }

        $tenant->delete();

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()?->id,
            'event' => 'tenant.deleted',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.tenants.index')
            ->with('status', 'Company deleted.');
    }
}
