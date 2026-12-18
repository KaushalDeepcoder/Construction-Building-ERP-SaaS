<?php

namespace App\Jobs;

use App\Jobs\Concerns\TenantAwareJob;
use App\Models\Company;
use App\Models\InventoryStock;
use App\Models\Site;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Notifications\SiteBudgetAlertNotification;
use App\Services\CompanyContext;
use App\Services\Erp\SiteFinanceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class CheckTenantAlertsJob implements ShouldQueue
{
    use Queueable, TenantAwareJob;

    private const ALERT_RATIO = 0.9;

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

            $companyIds = Company::withoutGlobalScopes()->where('tenant_id', $this->tenantId)->pluck('id');
            foreach ($companyIds as $companyId) {
                app(CompanyContext::class)->runFor((int) $companyId, fn () => $this->sendBudgetAlerts($users));
            }
        });
    }

    /**
     * Alerts when a site has used 90% of its total budget or of any cost head (actuals from source documents).
     *
     * @param  Collection<int, User>  $users
     */
    private function sendBudgetAlerts(Collection $users): void
    {
        $finance = app(SiteFinanceService::class);
        $siteIds = Site::query()->where('budget_base_amount', '>', 0)
            ->orWhereHas('budgets', fn ($q) => $q->where('allocated_amount', '>', 0))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $overview = $finance->overview($siteIds);

        foreach (Site::query()->whereIn('id', $siteIds)->get() as $site) {
            $summary = $overview[$site->id];
            $alerts = [];
            if ($summary['budget'] > 0 && $summary['spent'] >= $summary['budget'] * self::ALERT_RATIO) {
                $alerts[] = ['Total budget', $summary['budget'], $summary['spent']];
            }
            foreach ($finance->costHeads($site, $summary) as $row) {
                if ($row['head'] && $row['allocated'] > 0 && $row['actual'] >= $row['allocated'] * self::ALERT_RATIO) {
                    $alerts[] = [$row['label'], $row['allocated'], $row['actual']];
                }
            }

            foreach ($alerts as [$head, $allocated, $spent]) {
                Notification::send($users, new SiteBudgetAlertNotification((int) $this->tenantId, (string) $site->name, $head, $allocated, $spent));
            }
        }
    }
}
