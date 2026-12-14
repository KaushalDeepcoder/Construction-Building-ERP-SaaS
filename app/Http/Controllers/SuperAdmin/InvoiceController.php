<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function markPaid(SubscriptionInvoice $invoice): RedirectResponse
    {
        $invoice->update([
            'status' => 'paid',
            'paid_at' => $invoice->paid_at ?? now(),
        ]);

        return back()->with('status', 'Invoice marked as paid.');
    }

    public function void(SubscriptionInvoice $invoice): RedirectResponse
    {
        $invoice->update(['status' => 'void']);

        return back()->with('status', 'Invoice voided.');
    }
}
