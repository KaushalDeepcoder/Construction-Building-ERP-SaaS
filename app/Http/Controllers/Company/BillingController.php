<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(TenantContext $context): View
    {
        $tenant = $context->getTenant();
        $subscription = $tenant->latestSubscription()->with('plan')->first();
        $plans = SubscriptionPlan::query()->where('is_active', true)->orderBy('display_order')->get();
        $invoices = SubscriptionInvoice::query()->latest()->take(15)->get();
        $payments = SubscriptionPayment::query()->with('invoice')->latest()->take(15)->get();
        $histories = SubscriptionHistory::query()->with(['fromPlan', 'toPlan'])->latest('created_at')->take(20)->get();

        return view('company.billing.index', compact(
            'tenant',
            'subscription',
            'plans',
            'invoices',
            'payments',
            'histories'
        ));
    }

    public function subscribe(Request $request, TenantContext $context, SubscriptionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);

        $tenant = $context->getTenant();
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($validated['plan_id']);
        $current = $tenant->latestSubscription()->with('plan')->first();

        if ($current && $current->plan_id !== $plan->id && $current->status !== 'expired') {
            $service->changePlan($current, $plan, $validated['billing_cycle'], $request->user());
            $message = 'Subscription plan updated. Please complete payment if an invoice was generated.';
        } else {
            $service->subscribeOrRenew($tenant, $plan, $validated['billing_cycle'], $request->user(), $current !== null);
            $message = 'Subscription renewal created. Please submit payment details for verification.';
        }

        return redirect()->route('company.billing.index')->with('status', $message);
    }

    public function storePayment(Request $request, TenantContext $context, SubscriptionService $service): RedirectResponse
    {
        $tenant = $context->getTenant();
        $subscription = $tenant->latestSubscription()->first();

        if (! $subscription) {
            return back()->withErrors(['payment' => 'No active or pending subscription found.']);
        }

        $validated = $request->validate([
            'invoice_id' => [
                'nullable',
                Rule::exists('subscription_invoices', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id)),
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(['bank_transfer', 'cash', 'cheque', 'manual'])],
            'transaction_reference' => ['required', 'string', 'max:150'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->submitManualPayment($tenant, $subscription, $validated, $request->file('proof'));

        return redirect()->route('company.billing.index')
            ->with('status', 'Payment submitted and awaiting Super Admin approval.');
    }

    public function showInvoice(SubscriptionInvoice $invoice, TenantContext $context): View
    {
        abort_if($invoice->tenant_id !== $context->getTenantId(), 404);
        $invoice->load(['tenant', 'subscription.plan', 'payments']);

        return view('company.billing.invoice', compact('invoice'));
    }

    public function showReceipt(SubscriptionPayment $payment, TenantContext $context): View
    {
        abort_if($payment->tenant_id !== $context->getTenantId() || $payment->status !== 'approved', 404);

        $payment->load(['tenant', 'subscription.plan', 'invoice']);

        return view('company.billing.receipt', compact('payment'));
    }
}
