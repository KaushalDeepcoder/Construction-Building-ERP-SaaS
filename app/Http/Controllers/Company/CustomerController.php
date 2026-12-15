<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::query();
        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
        }

        $customers = $query->latest()->paginate(15)->withQueryString();

        return view('company.customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('company.customers.create');
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateCustomer($request, $context->getTenantId());
        $validated['current_balance'] = $validated['opening_balance'] ?? 0;
        $validated['is_active'] = $request->boolean('is_active', true);

        Customer::create($validated);

        return redirect()->route('company.customers.index')->with('status', 'Customer created successfully.');
    }

    public function edit(Customer $customer): View
    {
        return view('company.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateCustomer($request, $context->getTenantId(), $customer->id);
        $validated['is_active'] = $request->boolean('is_active');
        $customer->update($validated);

        return redirect()->route('company.customers.index')->with('status', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('company.customers.index')->with('status', 'Customer deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomer(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('customers', 'code')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);
    }
}
