<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $revenueTotal = (float) SubscriptionPayment::query()->where('status', 'approved')->sum('amount');
        $pendingAmount = (float) SubscriptionPayment::query()->where('status', 'pending')->sum('amount');
        $unpaidInvoicesTotal = (float) SubscriptionInvoice::query()->whereIn('status', ['unpaid', 'overdue'])->sum('total_amount');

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

        return view('admin.reports.index', compact(
            'revenueTotal',
            'pendingAmount',
            'unpaidInvoicesTotal',
            'tenantsByStatus',
            'subscriptionsByPlan',
            'subscriptionsByStatus'
        ));
    }
}
