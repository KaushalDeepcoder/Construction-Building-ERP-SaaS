<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = SubscriptionPayment::query()->with(['tenant', 'subscription.plan', 'invoice']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('payment_reference', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $payments = $query->latest()->paginate(15)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }

    public function show(SubscriptionPayment $payment): View
    {
        $payment->load(['tenant', 'subscription.plan', 'invoice', 'reviewer']);

        return view('admin.payments.show', compact('payment'));
    }

    public function approve(Request $request, SubscriptionPayment $payment, SubscriptionService $service): RedirectResponse
    {
        if ($payment->status === 'approved') {
            return back()->with('status', 'Payment is already approved.');
        }

        $service->approvePayment($payment, $request->user());

        return back()->with('status', 'Payment approved and subscription activated.');
    }

    public function reject(Request $request, SubscriptionPayment $payment, SubscriptionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $service->rejectPayment($payment, $request->user(), $validated['rejection_reason']);

        return back()->with('status', 'Payment rejected.');
    }
}
