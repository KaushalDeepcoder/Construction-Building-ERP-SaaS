<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::query();
        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
        }

        $suppliers = $query->latest()->paginate(15)->withQueryString();

        return view('company.suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('company.suppliers.create');
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateSupplier($request, $context->getTenantId());
        $validated['current_balance'] = $validated['opening_balance'] ?? 0;
        $validated['is_active'] = $request->boolean('is_active', true);

        Supplier::create($validated);

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier created successfully.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('company.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateSupplier($request, $context->getTenantId(), $supplier->id);
        $validated['is_active'] = $request->boolean('is_active');
        $supplier->update($validated);

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSupplier(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('suppliers', 'code')->where('tenant_id', $tenantId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:191'],
            'supplier_type' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'gst_no' => ['nullable', 'string', 'max:100'],
            'tin_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);
    }
}
