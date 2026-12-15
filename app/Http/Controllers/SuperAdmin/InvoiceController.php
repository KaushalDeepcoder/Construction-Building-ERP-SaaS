<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = SubscriptionInvoice::query()->with(['tenant', 'subscription.plan']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();

        return view('admin.invoices.index', compact('invoices'));
    }

    public function show(SubscriptionInvoice $invoice): View
    {
        $invoice->load(['tenant', 'subscription.plan', 'payments']);

        return view('admin.invoices.show', compact('invoice'));
    }

    public function print(SubscriptionInvoice $invoice): View
    {
        $invoice->load(['tenant', 'subscription.plan', 'payments']);

        return view('admin.invoices.pdf', compact('invoice'));
    }

    public function markPaid(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'paid') {
            return back()->with('status', 'Invoice is already paid.');
        }

        DB::transaction(function () use ($request, $invoice): void {
            $now = now();
            $invoice->update([
                'status' => 'paid',
                'paid_at' => $invoice->paid_at ?? $now,
            ]);

            $hasApprovedPayment = SubscriptionPayment::withoutTenantScope()
                ->where('invoice_id', $invoice->id)
                ->where('status', 'approved')
                ->exists();

            if (! $hasApprovedPayment) {
                SubscriptionPayment::withoutTenantScope()->create([
                    'tenant_id' => $invoice->tenant_id,
                    'subscription_id' => $invoice->subscription_id,
                    'invoice_id' => $invoice->id,
                    'payment_reference' => 'PAY-'.strtoupper(Str::random(10)),
                    'receipt_number' => 'RCPT-'.date('Y').'-'.strtoupper(Str::random(6)),
                    'amount' => $invoice->total_amount,
                    'currency' => $invoice->currency,
                    'payment_method' => 'manual',
                    'status' => 'approved',
                    'paid_at' => $now,
                    'reviewed_by' => $request->user()?->id,
                    'reviewed_at' => $now,
                    'notes' => 'Marked paid by Super Admin',
                ]);
            }

            if ($invoice->subscription && $invoice->subscription->status === 'pending_payment') {
                $invoice->subscription->update(['status' => 'active']);
            }
        });

        return back()->with('status', 'Invoice marked as paid.');
    }

    public function void(SubscriptionInvoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => 'void']);

        return back()->with('status', 'Invoice voided.');
    }
}
