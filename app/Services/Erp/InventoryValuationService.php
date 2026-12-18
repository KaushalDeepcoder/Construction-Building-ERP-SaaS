<?php

namespace App\Services\Erp;

use App\Models\PurchaseItem;
use App\Services\CompanyContext;
use App\Services\TenantContext;

/**
 * Weighted-average inventory cost from purchase items (legacy InventoryValuationService parity).
 */
class InventoryValuationService
{
    /**
     * Current WAC per product_id across purchase history (tenant/company scoped).
     *
     * @return array<int, float> product_id => unit cost
     */
    public function currentUnitCosts(): array
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();

        $rows = PurchaseItem::query()
            ->where('tenant_id', $tenantId)
            ->where('company_id', $companyId)
            ->selectRaw('product_id, SUM(quantity * unit_price) as value, SUM(quantity) as qty')
            ->where('quantity', '>', 0)
            ->groupBy('product_id')
            ->get();

        $costs = [];
        foreach ($rows as $row) {
            $qty = (float) $row->qty;
            if ($qty > 0.0001) {
                $costs[(int) $row->product_id] = round((float) $row->value / $qty, 6);
            }
        }

        return $costs;
    }
}
