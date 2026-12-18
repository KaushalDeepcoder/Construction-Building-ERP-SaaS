<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Company scoping is now strict (no NULL-company fallback), so every business row needs an owner.
 * Child rows inherit from their parent document; everything else goes to the tenant's default company.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> child table => [parent table, foreign key] */
    private const CHILD_TABLES = [
        'site_budgets' => ['sites', 'site_id'],
        'purchase_items' => ['purchases', 'purchase_id'],
        'sale_items' => ['sales', 'sale_id'],
        'order_items' => ['orders', 'order_id'],
        'sales_invoice_items' => ['sales_invoices', 'sales_invoice_id'],
        'expenses' => ['sites', 'site_id'],
        'wastages' => ['sites', 'site_id'],
    ];

    private const TENANT_DEFAULT_TABLES = [
        'sites', 'customers', 'suppliers', 'products', 'categories', 'units', 'warehouses',
        'bank_accounts', 'cash_in_hands', 'cash_in_hand_transactions', 'accounts', 'taxes',
        'expense_categories', 'purchases', 'purchase_items', 'purchase_returns', 'orders', 'order_items',
        'sales', 'sale_items', 'sale_returns', 'sales_invoices', 'sales_invoice_items', 'erp_payments',
        'finance_payments', 'invoice_settlements', 'expenses', 'site_budgets', 'inventory_stocks',
        'stock_movements', 'site_stock_balances', 'warehouse_transfers', 'wastages', 'order_returns',
        'credit_debit_notes', 'party_ledger_entries', 'journal_entries', 'journal_lines', 'gl_accounts',
        'bank_statements', 'bank_statement_lines', 'document_number_sequences',
    ];

    public function up(): void
    {
        foreach (self::CHILD_TABLES as $table => [$parent, $foreignKey]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'company_id') || ! Schema::hasColumn($table, $foreignKey)) {
                continue;
            }

            DB::table($table)
                ->join($parent, "{$parent}.id", '=', "{$table}.{$foreignKey}")
                ->whereNull("{$table}.company_id")
                ->whereNotNull("{$parent}.company_id")
                ->update(["{$table}.company_id" => DB::raw("{$parent}.company_id")]);
        }

        $defaultCompanyByTenant = DB::table('companies')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get(['id', 'tenant_id'])
            ->unique('tenant_id')
            ->pluck('id', 'tenant_id');

        foreach (self::TENANT_DEFAULT_TABLES as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'company_id') || ! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            foreach ($defaultCompanyByTenant as $tenantId => $companyId) {
                DB::table($table)
                    ->where('tenant_id', $tenantId)
                    ->whereNull('company_id')
                    ->update(['company_id' => $companyId]);
            }
        }
    }

    public function down(): void
    {
        // Ownership backfill is not reversible; leaving company_id populated is harmless.
    }
};
