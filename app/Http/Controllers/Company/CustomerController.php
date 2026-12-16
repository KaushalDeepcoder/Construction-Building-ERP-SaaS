<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCustomerRequest;
use App\Http\Requests\Company\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::query()->withCount('sites');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%");
            });
        }

        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $sortField = in_array($request->input('sort'), ['code', 'name', 'email', 'phone', 'current_balance', 'created_at', 'id'], true)
            ? (string) $request->input('sort')
            : 'id';
        $sortDir = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50], true)
            ? (int) $request->input('per_page')
            : 15;

        $customers = $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();

        return view('company.customers.index', compact('customers', 'sortField', 'sortDir', 'perPage'));
    }

    public function create(): View
    {
        return view('company.customers.create');
    }

    public function store(StoreCustomerRequest $request, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $validated = $request->validated();
        $validated['tenant_id'] = $context->getTenantId();
        $validated['company_id'] = $companyContext->getCompanyId();
        if (empty($validated['code'])) {
            $validated['code'] = 'CUST-'.strtoupper(substr(uniqid('', true), -6));
        }
        $validated['current_balance'] = $validated['opening_balance'] ?? 0;
        $validated['is_active'] = $request->boolean('is_active', true);

        Customer::create($validated);

        return redirect()->route('company.customers.index')->with('status', 'Customer created successfully.');
    }

    public function show(Customer $customer): View
    {
        $customer->load(['sites' => fn ($q) => $q->orderBy('name')]);

        return view('company.customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        return view('company.customers.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validated();
        if (empty($validated['code'])) {
            unset($validated['code']);
        }
        $validated['is_active'] = $request->boolean('is_active');
        $customer->update($validated);

        return redirect()->route('company.customers.index')->with('status', 'Customer updated successfully.');
    }

    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('status', 'Customer status updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sites()->exists() || $customer->primarySites()->exists()) {
            return back()->withErrors([
                'customer' => 'Cannot delete customer because it is assigned to one or more sites.',
            ]);
        }

        if ($customer->orders()->exists() || $customer->salesInvoices()->exists()) {
            return back()->withErrors([
                'customer' => 'Cannot delete customer because it has linked orders or invoices.',
            ]);
        }

        $customer->delete();

        return redirect()->route('company.customers.index')->with('status', 'Customer deleted.');
    }
}
