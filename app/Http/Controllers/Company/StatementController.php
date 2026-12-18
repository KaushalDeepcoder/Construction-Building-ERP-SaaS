<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\CompanyContext;
use App\Services\Erp\PartyLedgerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatementController extends Controller
{
    public function customers(Request $request, CompanyContext $companyContext, PartyLedgerService $ledger): View
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $customers = Customer::query()->orderBy('name')->get();
        $selectedCustomer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : $customers->first();

        $statement = $selectedCustomer ? $ledger->customerStatement($selectedCustomer, $dateFrom, $dateTo) : null;
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.statements.customers', compact('customers', 'selectedCustomer', 'statement', 'defaultCurrencyCode'));
    }

    public function suppliers(Request $request, CompanyContext $companyContext, PartyLedgerService $ledger): View
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $suppliers = Supplier::query()->orderBy('name')->get();
        $selectedSupplier = $request->filled('supplier_id')
            ? Supplier::query()->find($request->integer('supplier_id'))
            : $suppliers->first();

        $statement = $selectedSupplier ? $ledger->supplierStatement($selectedSupplier, $dateFrom, $dateTo) : null;
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.statements.suppliers', compact('suppliers', 'selectedSupplier', 'statement', 'defaultCurrencyCode'));
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return [$validated['date_from'] ?? null, $validated['date_to'] ?? null];
    }
}
