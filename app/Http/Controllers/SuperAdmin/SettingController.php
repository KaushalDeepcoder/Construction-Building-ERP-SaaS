<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'platform_name' => PlatformSetting::getValue('general', 'platform_name', 'Construction Building ERP SaaS'),
            'support_email' => PlatformSetting::getValue('general', 'support_email', 'support@example.com'),
            'default_currency' => PlatformSetting::getValue('billing', 'default_currency', 'USD'),
            'invoice_prefix' => PlatformSetting::getValue('billing', 'invoice_prefix', 'INV'),
            'tax_rate' => PlatformSetting::getValue('billing', 'tax_rate', '0'),
            'default_trial_days' => PlatformSetting::getValue('subscription', 'default_trial_days', '14'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:150'],
            'support_email' => ['required', 'email', 'max:150'],
            'default_currency' => ['required', 'string', 'size:3'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        PlatformSetting::setValue('general', 'platform_name', $validated['platform_name']);
        PlatformSetting::setValue('general', 'support_email', $validated['support_email']);
        PlatformSetting::setValue('billing', 'default_currency', strtoupper($validated['default_currency']));
        PlatformSetting::setValue('billing', 'invoice_prefix', strtoupper($validated['invoice_prefix']));
        PlatformSetting::setValue('billing', 'tax_rate', $validated['tax_rate']);
        PlatformSetting::setValue('subscription', 'default_trial_days', $validated['default_trial_days'], 'integer');

        return back()->with('status', 'Platform settings saved successfully.');
    }
}
