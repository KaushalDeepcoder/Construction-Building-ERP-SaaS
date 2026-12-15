<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\TenantSetting;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(TenantContext $context): View
    {
        $tenant = $context->getTenant();

        $settings = TenantSetting::query()
            ->where('group', 'general')
            ->pluck('value', 'key');

        return view('company.settings.index', compact('tenant', 'settings'));
    }

    public function update(Request $request, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $tenant = $context->getTenant();
        $company = $companyContext->getCompany();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'primary_color' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'currency' => ['required', 'string', 'size:3'],
            'timezone' => ['required', 'string', 'max:64'],
            'date_format' => ['required', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($request, $tenant, $company, $validated): void {
            $logoPath = $tenant->logo_path;

            if ($request->hasFile('logo')) {
                if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = $request->file('logo')->store("tenants/{$tenant->uuid}/logo", 'public');
            }

            $tenant->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'tax_number' => $validated['tax_number'] ?? null,
                'address_line_1' => $validated['address_line_1'] ?? null,
                'address_line_2' => $validated['address_line_2'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'country' => $validated['country'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'primary_color' => $validated['primary_color'] ?? $tenant->primary_color,
                'logo_path' => $logoPath,
            ]);

            if ($company) {
                $company->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'tin_number' => $validated['tax_number'] ?? null,
                    'address' => $validated['address_line_1'] ?? null,
                    'logo_path' => $logoPath,
                ]);
            }

            foreach ([
                'currency' => strtoupper($validated['currency']),
                'timezone' => $validated['timezone'],
                'date_format' => $validated['date_format'],
            ] as $key => $value) {
                TenantSetting::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'group' => 'general', 'key' => $key],
                    ['value' => $value, 'type' => 'string']
                );
            }
        });

        return back()->with('status', 'Company profile and settings updated successfully.');
    }
}
