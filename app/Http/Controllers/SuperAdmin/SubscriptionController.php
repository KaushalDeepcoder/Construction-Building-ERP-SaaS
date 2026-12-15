<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Subscription::query()->with(['tenant', 'plan']);

        if ($search = trim((string) $request->input('search'))) {
            $query->whereHas('tenant', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($cycle = $request->input('billing_cycle')) {
            $query->where('billing_cycle', $cycle);
        }

        $subscriptions = $query->latest()->paginate(15)->withQueryString();

        return view('admin.subscriptions.index', compact('subscriptions'));
    }

    public function create(): View
    {
        $tenants = Tenant::query()->orderBy('name')->get();
        $plans = SubscriptionPlan::query()->where('is_active', true)->orderBy('display_order')->get();

        return view('admin.subscriptions.create', compact('tenants', 'plans'));
    }

    public function store(Request $request, SubscriptionService $subscriptionService): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', Rule::in(['trial', 'monthly', 'yearly'])],
            'status' => ['required', Rule::in(['trial', 'active', 'pending_payment'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subscription = DB::transaction(function () use ($validated, $request, $subscriptionService): Subscription {
            $plan = SubscriptionPlan::query()->findOrFail($validated['plan_id']);
            $tenant = Tenant::query()->findOrFail($validated['tenant_id']);

            $amount = match ($validated['billing_cycle']) {
                'trial' => 0.00,
                'yearly' => (float) $plan->yearly_price,
                default => (float) $plan->monthly_price,
            };

            $now = now();
            $endsAt = match ($validated['billing_cycle']) {
                'trial' => $now->copy()->addDays(max(1, $plan->trial_days)),
                'yearly' => $now->copy()->addYear(),
                default => $now->copy()->addMonth(),
            };

            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $validated['billing_cycle'],
                'status' => $validated['status'],
                'amount' => $amount,
                'currency' => $plan->currency,
                'trial_starts_at' => $validated['billing_cycle'] === 'trial' ? $now : null,
                'trial_ends_at' => $validated['billing_cycle'] === 'trial' ? $endsAt : null,
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            if ($amount > 0) {
                $invoice = $subscriptionService->generateInvoice($tenant, $subscription, $plan, $validated['billing_cycle'], $amount);
                if ($validated['status'] === 'active') {
                    $invoice->update(['status' => 'paid', 'paid_at' => $now]);
                }
            }

            SubscriptionHistory::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'to_plan_id' => $plan->id,
                'action' => $validated['billing_cycle'] === 'trial' ? 'trial_started' : 'created',
                'to_status' => $validated['status'],
                'performed_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            return $subscription;
        });

        return redirect()
            ->route('admin.subscriptions.show', $subscription)
            ->with('status', 'Subscription created successfully.');
    }

    public function show(Subscription $subscription): View
    {
        $subscription->load(['tenant', 'plan', 'invoices', 'payments', 'histories.performer']);
        $plans = SubscriptionPlan::query()->where('is_active', true)->orderBy('display_order')->get();

        return view('admin.subscriptions.show', compact('subscription', 'plans'));
    }

    public function changePlan(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);

        $newPlan = SubscriptionPlan::query()->findOrFail($validated['plan_id']);
        $service->changePlan($subscription, $newPlan, $validated['billing_cycle'], $request->user());

        return back()->with('status', "Subscription plan changed to {$newPlan->name}.");
    }

    public function renew(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        $cycle = $subscription->billing_cycle === 'yearly' ? 'yearly' : 'monthly';
        $renewed = $service->subscribeOrRenew($subscription->tenant, $subscription->plan, $cycle, $request->user(), true);

        return redirect()->route('admin.subscriptions.show', $renewed)->with('status', 'Subscription renewed.');
    }

    public function updateStatus(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['trial', 'active', 'pending_payment', 'expired', 'cancelled', 'suspended'])],
        ]);

        DB::transaction(function () use ($subscription, $validated, $request): void {
            $oldStatus = $subscription->status;
            $subscription->update([
                'status' => $validated['status'],
                'cancelled_at' => $validated['status'] === 'cancelled' ? now() : $subscription->cancelled_at,
            ]);

            $action = match ($validated['status']) {
                'active' => 'activated',
                'expired' => 'expired',
                'cancelled' => 'cancelled',
                'suspended' => 'suspended',
                default => 'activated',
            };

            SubscriptionHistory::create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'from_plan_id' => $subscription->plan_id,
                'to_plan_id' => $subscription->plan_id,
                'action' => $action,
                'from_status' => $oldStatus,
                'to_status' => $validated['status'],
                'performed_by' => $request->user()->id,
            ]);
        });

        return back()->with('status', "Subscription status updated to {$validated['status']}.");
    }
}
