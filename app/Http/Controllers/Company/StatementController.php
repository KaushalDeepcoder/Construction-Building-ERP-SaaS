<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatementController extends Controller
{
    public function customers(Request $request): View
    {
        $customers = Customer::query()->orderBy('name')->get();
        $selectedCustomer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : $customers->first();

        $sales = $selectedCustomer ? Sale::query()->where('customer_id', $selectedCustomer->id)->latest()->get() : collect();
        $payments = $selectedCustomer ? ErpPayment::query()->where('customer_id', $selectedCustomer->id)->latest()->get() : collect();

        return view('company.statements.customers', compact('customers', 'selectedCustomer', 'sales', 'payments'));
    }

    public function suppliers(Request $request): View
    {
        $suppliers = Supplier::query()->orderBy('name')->get();
        $selectedSupplier = $request->filled('supplier_id')
            ? Supplier::query()->find($request->integer('supplier_id'))
            : $suppliers->first();

        $purchases = $selectedSupplier ? Purchase::query()->where('supplier_id', $selectedSupplier->id)->latest()->get() : collect();
        $payments = $selectedSupplier ? ErpPayment::query()->where('supplier_id', $selectedSupplier->id)->latest()->get() : collect();

        return view('company.statements.suppliers', compact('suppliers', 'selectedSupplier', 'purchases', 'payments'));
    }
}
