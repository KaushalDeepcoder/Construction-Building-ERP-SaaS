<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'platform_name' => PlatformSetting::getValue('general', 'platform_name', 'Construction Building ERP SaaS'),
            'support_email' => PlatformSetting::getValue('general', 'support_email', 'support@example.com'),
            'contact_phone' => PlatformSetting::getValue('general', 'contact_phone', ''),
            'contact_address' => PlatformSetting::getValue('general', 'contact_address', ''),
            'timezone' => PlatformSetting::getValue('general', 'timezone', config('app.timezone', 'UTC')),
            'platform_logo' => PlatformSetting::getValue('general', 'platform_logo', ''),
            'default_currency' => PlatformSetting::getValue('billing', 'default_currency', 'USD'),
            'invoice_prefix' => PlatformSetting::getValue('billing', 'invoice_prefix', 'INV'),
            'tax_rate' => PlatformSetting::getValue('billing', 'tax_rate', '0'),
            'default_trial_days' => PlatformSetting::getValue('subscription', 'default_trial_days', '14'),
            'notify_on_payment' => PlatformSetting::getValue('notifications', 'notify_on_payment', '1'),
            'notify_on_ticket' => PlatformSetting::getValue('notifications', 'notify_on_ticket', '1'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:150'],
            'support_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'platform_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'default_currency' => ['required', 'string', 'size:3'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        if ($request->hasFile('platform_logo')) {
            $oldLogo = PlatformSetting::getValue('general', 'platform_logo', '');
            $file = $request->file('platform_logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $path = $file->storeAs('platform/logo', Str::uuid().'.'.$ext, 'public');
            PlatformSetting::setValue('general', 'platform_logo', $path);
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
        }

        PlatformSetting::setValue('general', 'platform_name', $validated['platform_name']);
        PlatformSetting::setValue('general', 'support_email', $validated['support_email']);
        PlatformSetting::setValue('general', 'contact_phone', $validated['contact_phone'] ?? '');
        PlatformSetting::setValue('general', 'contact_address', $validated['contact_address'] ?? '');
        if (! empty($validated['timezone'])) {
            PlatformSetting::setValue('general', 'timezone', $validated['timezone']);
        }
        PlatformSetting::setValue('billing', 'default_currency', strtoupper($validated['default_currency']));
        PlatformSetting::setValue('billing', 'invoice_prefix', strtoupper($validated['invoice_prefix']));
        PlatformSetting::setValue('billing', 'tax_rate', $validated['tax_rate']);
        PlatformSetting::setValue('subscription', 'default_trial_days', $validated['default_trial_days'], 'integer');
        PlatformSetting::setValue('notifications', 'notify_on_payment', $request->boolean('notify_on_payment', true) ? '1' : '0', 'boolean');
        PlatformSetting::setValue('notifications', 'notify_on_ticket', $request->boolean('notify_on_ticket', true) ? '1' : '0', 'boolean');

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'event' => 'platform.settings_updated',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Platform settings saved successfully.');
    }
}
