<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Services\TenantProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CompanyRegistrationController extends Controller
{
    public function create(): View
    {
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        return view('auth.register', compact('plans'));
    }

    public function store(Request $request, TenantProvisioningService $provisioning): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:191'],
            'company_email' => ['required', 'email', 'max:191'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'admin_name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'billing_cycle' => ['nullable', Rule::in(['trial', 'monthly', 'yearly'])],
        ]);

        $tenant = $provisioning->createTenant([
            'name' => $validated['company_name'],
            'email' => $validated['company_email'],
            'phone' => $validated['company_phone'] ?? null,
            'status' => 'active',
            'admin_name' => $validated['admin_name'],
            'admin_email' => $validated['email'],
            'admin_password' => $validated['password'],
            'plan_id' => $validated['plan_id'] ?? null,
            'billing_cycle' => $validated['billing_cycle'] ?? 'trial',
        ]);

        $adminUser = $tenant->users()->where('email', $validated['email'])->firstOrFail();

        Auth::login($adminUser);
        $request->session()->regenerate();

        return redirect()->route('company.dashboard')
            ->with('status', 'Company workspace created successfully.');
    }
}
