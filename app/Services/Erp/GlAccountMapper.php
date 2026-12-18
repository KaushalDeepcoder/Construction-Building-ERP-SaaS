<?php

namespace App\Services\Erp;

use App\Models\GlAccount;
use App\Models\JournalLine;
use App\Services\CompanyContext;
use App\Services\TenantContext;

class GlAccountMapper
{
    /** @var array<string, int> */
    private array $cache = [];

    private const MAP = [
        JournalLine::TYPE_BANK => ['1000', 'Bank Accounts', 'asset'],
        JournalLine::TYPE_CASH => ['1010', 'Cash In-Hand', 'asset'],
        JournalLine::TYPE_CUSTOMER => ['1100', 'Accounts Receivable', 'asset'],
        JournalLine::TYPE_WHT_RECEIVABLE => ['1150', 'Withholding VAT / Tax Receivable', 'asset'],
        JournalLine::TYPE_INVENTORY => ['1200', 'Inventory', 'asset'],
        JournalLine::TYPE_FIXED_ASSET => ['1300', 'Fixed Assets', 'asset'],
        JournalLine::TYPE_SUPPLIER => ['2000', 'Accounts Payable', 'liability'],
        JournalLine::TYPE_ASSET_PAYABLE => ['2050', 'Assets Payable', 'liability'],
        JournalLine::TYPE_LOAN => ['2100', 'Loans Payable', 'liability'],
        JournalLine::TYPE_VAT_PAYABLE => ['2200', 'VAT Payable', 'liability'],
        JournalLine::TYPE_WHT_PAYABLE => ['2210', 'Withholding Tax Payable', 'liability'],
        JournalLine::TYPE_CAPITAL => ['3000', 'Owner Capital', 'equity'],
        JournalLine::TYPE_REVENUE => ['4000', 'Sales Revenue', 'revenue'],
        JournalLine::TYPE_GAIN => ['4100', 'Gain on Disposal', 'revenue'],
        JournalLine::TYPE_EXPENSE => ['5000', 'Operating Expenses', 'expense'],
        JournalLine::TYPE_COGS => ['5100', 'Cost of Goods Sold', 'expense'],
        JournalLine::TYPE_DEPRECIATION_EXPENSE => ['5200', 'Depreciation Expense', 'expense'],
    ];

    public function accountIdFor(string $lineType): int
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $companyId = app(CompanyContext::class)->getCompanyId();
        [$code, $name, $type] = self::MAP[$lineType] ?? ['5000', 'Operating Expenses', 'expense'];

        $cacheKey = "{$tenantId}:{$companyId}:{$code}";
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $account = GlAccount::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'code' => $code,
            ],
            [
                'name' => $name,
                'type' => $type,
                'is_active' => true,
            ]
        );

        return $this->cache[$cacheKey] = $account->id;
    }
}
