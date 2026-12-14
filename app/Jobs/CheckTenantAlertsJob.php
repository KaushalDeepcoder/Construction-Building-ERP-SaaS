<?php

namespace App\Jobs;

use App\Jobs\Concerns\TenantAwareJob;
use App\Models\InventoryStock;
use App\Models\SiteBudget;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Notifications\SiteBudgetAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class CheckTenantAlertsJob implements ShouldQueue
{
    use Queueable, TenantAwareJob;

    public function __construct(int $tenantId)
    {
        $this->setTenantContext($tenantId);
    }

    public function handle(): void
    {
        $this->runInTenantContext(function (): void {
            $users = User::query()
                ->where('tenant_id', $this->tenantId)
                ->where('status', 'active')
                ->get();

            if ($users->isEmpty()) {
                return;
            }

            $lowStocks = InventoryStock::query()
                ->with(['product', 'warehouse'])
                ->whereHas('product', fn ($q) => $q->whereColumn('inventory_stocks.quantity', '<=', 'products.reorder_level'))
                ->get();

            foreach ($lowStocks as $stock) {
                Notification::send($users, new LowStockAlertNotification(
                    (int) $this->tenantId,
                    (string) $stock->product?->name,
                    (string) $stock->warehouse?->name,
                    (float) $stock->quantity,
                    (float) ($stock->product?->reorder_level ?? 0)
                ));
            }

            $budgetAlerts = SiteBudget::query()
                ->with('site')
                ->where('allocated_amount', '>', 0)
                ->whereRaw('spent_amount >= (allocated_amount * 0.9)')
                ->get();

            foreach ($budgetAlerts as $budget) {
                Notification::send($users, new SiteBudgetAlertNotification(
                    (int) $this->tenantId,
                    (string) $budget->site?->name,
                    $budget->cost_head,
                    (float) $budget->allocated_amount,
                    (float) $budget->spent_amount
                ));
            }
        });
    }
}
