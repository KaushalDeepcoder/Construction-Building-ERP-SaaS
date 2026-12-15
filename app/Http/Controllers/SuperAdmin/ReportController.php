<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $status = $request->input('status');

        $paymentsQuery = SubscriptionPayment::query()
            ->with(['tenant', 'subscription.plan'])
            ->when($from && $to, fn ($q) => $q->whereBetween(DB::raw('DATE(created_at)'), [$from, $to]));

        $revenueTotal = (float) (clone $paymentsQuery)->where('status', 'approved')->sum('amount');
        $pendingAmount = (float) (clone $paymentsQuery)->where('status', 'pending')->sum('amount');

        $invoicesQuery = SubscriptionInvoice::query()
            ->when($from && $to, fn ($q) => $q->whereBetween(DB::raw('DATE(issued_at)'), [$from, $to]));

        $unpaidInvoicesTotal = (float) (clone $invoicesQuery)->whereIn('status', ['unpaid', 'overdue'])->sum('total_amount');

        $tenantsByStatus = Tenant::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $subscriptionsByStatus = Subscription::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $subscriptionsByPlan = Subscription::query()
            ->join('subscription_plans', 'subscriptions.plan_id', '=', 'subscription_plans.id')
            ->select('subscription_plans.name', DB::raw('COUNT(*) as total'))
            ->groupBy('subscription_plans.name')
            ->get();

        $companies = Tenant::query()
            ->with('latestSubscription.plan')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->take(25)
            ->get();

        $payments = (clone $paymentsQuery)->latest()->take(25)->get();

        $expiringSubscriptions = Subscription::query()
            ->with(['tenant', 'plan'])
            ->where(function ($q): void {
                $q->where('status', 'expired')
                    ->orWhere(function ($q2): void {
                        $q2->whereIn('status', ['active', 'trial'])
                            ->whereNotNull('ends_at')
                            ->where('ends_at', '<=', now()->addDays(30));
                    });
            })
            ->orderBy('ends_at')
            ->take(25)
            ->get();

        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($payments): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Payment Ref', 'Company', 'Plan', 'Amount', 'Currency', 'Status', 'Date']);
                foreach ($payments as $p) {
                    fputcsv($handle, [
                        $p->payment_reference,
                        $p->tenant?->name ?? '-',
                        $p->subscription?->plan?->name ?? '-',
                        $p->amount,
                        $p->currency,
                        $p->status,
                        $p->created_at?->toDateTimeString(),
                    ]);
                }
                fclose($handle);
            }, 'saas-platform-report.csv');
        }

        return view('admin.reports.index', compact(
            'revenueTotal',
            'pendingAmount',
            'unpaidInvoicesTotal',
            'tenantsByStatus',
            'subscriptionsByPlan',
            'subscriptionsByStatus',
            'companies',
            'payments',
            'expiringSubscriptions',
            'from',
            'to',
            'status'
        ));
    }
}
