<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Purchase;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Services\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatementController extends Controller
{
    public function customers(Request $request, CompanyContext $companyContext): View
    {
        $customers = Customer::query()->orderBy('name')->get();
        $selectedCustomer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : $customers->first();

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $invoices = collect();
        $payments = collect();
        $ledger = collect();

        if ($selectedCustomer) {
            $invQ = SalesInvoice::query()->where('customer_id', $selectedCustomer->id);
            $payQ = ErpPayment::query()->where('customer_id', $selectedCustomer->id);

            if ($dateFrom) {
                $invQ->whereDate('invoice_date', '>=', $dateFrom);
                $payQ->whereDate('payment_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $invQ->whereDate('invoice_date', '<=', $dateTo);
                $payQ->whereDate('payment_date', '<=', $dateTo);
            }

            $invoices = $invQ->latest('invoice_date')->get();
            $payments = $payQ->latest('payment_date')->get();

            $entries = collect();
            foreach ($invoices as $inv) {
                $entries->push([
                    'date' => $inv->invoice_date?->format('Y-m-d') ?? '',
                    'type' => 'Invoice',
                    'reference' => $inv->number,
                    'debit' => (float) $inv->grand_total,
                    'credit' => 0.0,
                ]);
            }
            foreach ($payments as $pay) {
                $entries->push([
                    'date' => $pay->payment_date?->format('Y-m-d') ?? '',
                    'type' => 'Payment (' . ucfirst(str_replace('_', ' ', $pay->payment_method)) . ')',
                    'reference' => $pay->reference_no,
                    'debit' => 0.0,
                    'credit' => (float) $pay->amount,
                ]);
            }

            $running = (float) ($selectedCustomer->opening_balance ?? 0);
            $ledger = $entries->sortBy('date')->values()->map(function (array $row) use (&$running) {
                $running = round($running + $row['debit'] - $row['credit'], 2);
                $row['balance'] = $running;

                return $row;
            });
        }

        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.statements.customers', compact(
            'customers',
            'selectedCustomer',
            'invoices',
            'payments',
            'ledger',
            'defaultCurrencyCode'
        ));
    }

    public function suppliers(Request $request, CompanyContext $companyContext): View
    {
        $suppliers = Supplier::query()->orderBy('name')->get();
        $selectedSupplier = $request->filled('supplier_id')
            ? Supplier::query()->find($request->integer('supplier_id'))
            : $suppliers->first();

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $purchases = collect();
        $payments = collect();
        $ledger = collect();

        if ($selectedSupplier) {
            $purQ = Purchase::query()->where('supplier_id', $selectedSupplier->id);
            $payQ = ErpPayment::query()->where('supplier_id', $selectedSupplier->id);

            if ($dateFrom) {
                $purQ->whereDate('purchase_date', '>=', $dateFrom);
                $payQ->whereDate('payment_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $purQ->whereDate('purchase_date', '<=', $dateTo);
                $payQ->whereDate('payment_date', '<=', $dateTo);
            }

            $purchases = $purQ->latest('purchase_date')->get();
            $payments = $payQ->latest('payment_date')->get();

            $entries = collect();
            foreach ($purchases as $pur) {
                $entries->push([
                    'date' => $pur->purchase_date?->format('Y-m-d') ?? '',
                    'type' => 'Purchase' . ($pur->currency ? " ({$pur->currency})" : ''),
                    'reference' => $pur->reference_no,
                    'credit' => $pur->toDefaultAmount((float) $pur->total_amount),
                    'debit' => 0.0,
                ]);
            }
            foreach ($payments as $pay) {
                $entries->push([
                    'date' => $pay->payment_date?->format('Y-m-d') ?? '',
                    'type' => 'Payment (' . ucfirst(str_replace('_', ' ', $pay->payment_method)) . ')',
                    'reference' => $pay->reference_no,
                    'credit' => 0.0,
                    'debit' => (float) $pay->amount,
                ]);
            }

            $running = (float) ($selectedSupplier->opening_balance ?? 0);
            $ledger = $entries->sortBy('date')->values()->map(function (array $row) use (&$running) {
                $running = round($running + $row['credit'] - $row['debit'], 2);
                $row['balance'] = $running;

                return $row;
            });
        }

        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.statements.suppliers', compact(
            'suppliers',
            'selectedSupplier',
            'purchases',
            'payments',
            'ledger',
            'defaultCurrencyCode'
        ));
    }
}
