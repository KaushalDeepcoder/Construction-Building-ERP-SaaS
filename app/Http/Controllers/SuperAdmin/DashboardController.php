<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_tenants' => Tenant::query()->count(),
            'active_tenants' => Tenant::query()->where('status', 'active')->count(),
            'active_subscriptions' => Subscription::query()->whereIn('status', ['active', 'trial'])->count(),
            'pending_payments' => SubscriptionPayment::query()->where('status', 'pending')->count(),
            'total_revenue' => (float) SubscriptionPayment::query()->where('status', 'approved')->sum('amount'),
            'unpaid_invoices' => SubscriptionInvoice::query()->whereIn('status', ['unpaid', 'overdue'])->count(),
            'active_plans' => SubscriptionPlan::query()->where('is_active', true)->count(),
            'open_tickets' => SupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count(),
            'total_company_users' => User::query()->where('is_super_admin', false)->count(),
        ];

        $recentTenants = Tenant::query()->latest()->take(5)->get();
        $recentPayments = SubscriptionPayment::query()->with(['tenant', 'subscription.plan'])->latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentTenants', 'recentPayments'));
    }
}
