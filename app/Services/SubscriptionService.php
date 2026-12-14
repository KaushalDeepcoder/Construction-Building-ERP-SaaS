<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\InvoiceGeneratedNotification;
use App\Notifications\PaymentApprovedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class SubscriptionService
{
    public function subscribeOrRenew(
        Tenant $tenant,
        SubscriptionPlan $plan,
        string $billingCycle,
        ?User $actor = null,
        bool $isRenewal = false
    ): Subscription {
        return DB::transaction(function () use ($tenant, $plan, $billingCycle, $actor, $isRenewal): Subscription {
            $now = now();

            if ($billingCycle === 'trial') {
                $days = max(1, (int) ($plan->trial_days ?: PlatformSetting::getValue('subscription', 'default_trial_days', 14)));
                $endsAt = $now->copy()->addDays($days);
                $status = 'trial';
                $amount = 0.00;
            } else {
                $billingCycle = $billingCycle === 'yearly' ? 'yearly' : 'monthly';
                $endsAt = $billingCycle === 'yearly' ? $now->copy()->addYear() : $now->copy()->addMonth();
                $status = 'pending_payment';
                $amount = $billingCycle === 'yearly' ? (float) $plan->yearly_price : (float) $plan->monthly_price;
            }

            $subscription = Subscription::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'status' => $status,
                'amount' => $amount,
                'currency' => $plan->currency ?: 'USD',
                'trial_starts_at' => $status === 'trial' ? $now : null,
                'trial_ends_at' => $status === 'trial' ? $endsAt : null,
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'created_by' => $actor?->id,
            ]);

            if ($amount > 0) {
                $this->generateInvoice($tenant, $subscription, $plan, $billingCycle, $amount);
            }

            SubscriptionHistory::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'to_plan_id' => $plan->id,
                'action' => $isRenewal ? 'renewed' : ($status === 'trial' ? 'trial_started' : 'created'),
                'to_status' => $status,
                'performed_by' => $actor?->id,
            ]);

            return $subscription;
        });
    }

    public function changePlan(
        Subscription $subscription,
        SubscriptionPlan $newPlan,
        string $billingCycle,
        ?User $actor = null
    ): Subscription {
        return DB::transaction(function () use ($subscription, $newPlan, $billingCycle, $actor): Subscription {
            $oldPlan = $subscription->plan;
            $oldStatus = $subscription->status;
            $billingCycle = $billingCycle === 'yearly' ? 'yearly' : 'monthly';

            $oldPrice = $billingCycle === 'yearly' ? (float) ($oldPlan?->yearly_price ?? 0) : (float) ($oldPlan?->monthly_price ?? 0);
            $newPrice = $billingCycle === 'yearly' ? (float) $newPlan->yearly_price : (float) $newPlan->monthly_price;

            $action = $newPrice >= $oldPrice ? 'upgraded' : 'downgraded';
            $newStatus = $newPrice > 0 ? 'pending_payment' : 'active';

            $subscription->update([
                'plan_id' => $newPlan->id,
                'billing_cycle' => $billingCycle,
                'status' => $newStatus,
                'amount' => $newPrice,
                'currency' => $newPlan->currency,
            ]);

            if ($newPrice > 0) {
                $this->generateInvoice($subscription->tenant, $subscription, $newPlan, $billingCycle, $newPrice);
            }

            SubscriptionHistory::withoutTenantScope()->create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'from_plan_id' => $oldPlan?->id,
                'to_plan_id' => $newPlan->id,
                'action' => $action,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'performed_by' => $actor?->id,
                'notes' => "Plan changed from {$oldPlan?->name} to {$newPlan->name}.",
            ]);

            return $subscription->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitManualPayment(
        Tenant $tenant,
        Subscription $subscription,
        array $data,
        ?UploadedFile $proof = null
    ): SubscriptionPayment {
        $proofPath = null;
        if ($proof !== null) {
            $proofPath = $proof->store("tenants/{$tenant->uuid}/payments", 'local');
        }

        return SubscriptionPayment::withoutTenantScope()->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_id' => $data['invoice_id'] ?? null,
            'payment_reference' => 'PAY-'.date('Y').'-'.strtoupper(Str::random(6)),
            'amount' => $data['amount'],
            'currency' => $subscription->currency,
            'payment_method' => $data['payment_method'] ?? 'bank_transfer',
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'proof_path' => $proofPath,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function approvePayment(SubscriptionPayment $payment, User $reviewer): SubscriptionPayment
    {
        if ($payment->status === 'approved') {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $reviewer): SubscriptionPayment {
            $receiptNumber = $payment->receipt_number ?: 'RCPT-'.date('Y').'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);

            $payment->update([
                'status' => 'approved',
                'receipt_number' => $receiptNumber,
                'paid_at' => $payment->paid_at ?? now(),
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($payment->invoice) {
                $payment->invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);
            }

            $subscription = $payment->subscription;
            if ($subscription) {
                $oldStatus = $subscription->status;
                $baseDate = ($subscription->ends_at && $subscription->ends_at->isFuture())
                    ? $subscription->ends_at->copy()
                    : now();

                $newEndsAt = $subscription->billing_cycle === 'yearly'
                    ? $baseDate->addYear()
                    : $baseDate->addMonth();

                $subscription->update([
                    'status' => 'active',
                    'starts_at' => $subscription->starts_at ?? now(),
                    'ends_at' => $newEndsAt,
                ]);

                SubscriptionHistory::withoutTenantScope()->create([
                    'tenant_id' => $subscription->tenant_id,
                    'subscription_id' => $subscription->id,
                    'from_plan_id' => $subscription->plan_id,
                    'to_plan_id' => $subscription->plan_id,
                    'action' => $oldStatus === 'expired' ? 'renewed' : 'activated',
                    'from_status' => $oldStatus,
                    'to_status' => 'active',
                    'performed_by' => $reviewer->id,
                    'notes' => "Payment {$payment->payment_reference} approved.",
                ]);
            }

            $freshPayment = $payment->fresh();
            $tenantUsers = User::query()
                ->where('tenant_id', $payment->tenant_id)
                ->where('status', 'active')
                ->get();

            if ($tenantUsers->isNotEmpty()) {
                Notification::send($tenantUsers, new PaymentApprovedNotification($freshPayment));
            }

            return $freshPayment;
        });
    }

    public function rejectPayment(SubscriptionPayment $payment, User $reviewer, string $reason): SubscriptionPayment
    {
        $payment->update([
            'status' => 'rejected',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        return $payment->fresh();
    }

    public function expireDueSubscriptions(): int
    {
        $now = now();
        $expiredCount = 0;

        $dueSubscriptions = Subscription::withoutTenantScope()
            ->where(function ($query) use ($now): void {
                $query->where('status', 'trial')
                    ->whereNotNull('trial_ends_at')
                    ->where('trial_ends_at', '<=', $now);
            })
            ->orWhere(function ($query) use ($now): void {
                $query->where('status', 'active')
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '<=', $now);
            })
            ->get();

        foreach ($dueSubscriptions as $subscription) {
            DB::transaction(function () use ($subscription, &$expiredCount): void {
                $oldStatus = $subscription->status;
                $subscription->update(['status' => 'expired']);

                SubscriptionHistory::withoutTenantScope()->create([
                    'tenant_id' => $subscription->tenant_id,
                    'subscription_id' => $subscription->id,
                    'from_plan_id' => $subscription->plan_id,
                    'to_plan_id' => $subscription->plan_id,
                    'action' => 'expired',
                    'from_status' => $oldStatus,
                    'to_status' => 'expired',
                    'notes' => 'Automatically expired by scheduler.',
                ]);

                $expiredCount++;
            });
        }

        return $expiredCount;
    }

    private function generateInvoice(
        Tenant $tenant,
        Subscription $subscription,
        SubscriptionPlan $plan,
        string $cycle,
        float $subtotal
    ): SubscriptionInvoice {
        $prefix = (string) PlatformSetting::getValue('billing', 'invoice_prefix', 'INV');
        $taxRate = (float) PlatformSetting::getValue('billing', 'tax_rate', 0);
        $taxAmount = round($subtotal * ($taxRate / 100), 2);
        $totalAmount = round($subtotal + $taxAmount, 2);

        $nextId = ((int) SubscriptionInvoice::withoutTenantScope()->max('id')) + 1;
        $invoiceNumber = $prefix.'-'.date('Y').'-'.str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);

        $invoice = SubscriptionInvoice::withoutTenantScope()->create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'currency' => $plan->currency ?: 'USD',
            'status' => 'unpaid',
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'billing_snapshot' => [
                'tenant_name' => $tenant->name,
                'plan_name' => $plan->name,
                'billing_cycle' => $cycle,
                'tax_rate' => $taxRate,
            ],
        ]);

        $tenantUsers = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->get();

        if ($tenantUsers->isNotEmpty()) {
            Notification::send($tenantUsers, new InvoiceGeneratedNotification($invoice));
        }

        return $invoice;
    }
}
