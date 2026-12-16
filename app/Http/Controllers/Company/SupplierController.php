<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('tin_number', 'like', "%{$search}%");
            });
        }

        if ($supplierType = trim((string) $request->input('supplier_type'))) {
            $query->where('supplier_type', $supplierType);
        }

        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $sortField = in_array($request->input('sort'), ['name', 'email', 'created_at', 'id'], true)
            ? (string) $request->input('sort')
            : 'id';
        $sortDir = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50], true)
            ? (int) $request->input('per_page')
            : 15;

        $suppliers = $query->orderBy($sortField, $sortDir)->paginate($perPage)->withQueryString();
        $supplierTypes = Supplier::SUPPLIER_TYPES;

        return view('company.suppliers.index', compact('suppliers', 'supplierTypes', 'sortField', 'sortDir', 'perPage'));
    }

    public function create(): View
    {
        $supplierTypes = Supplier::SUPPLIER_TYPES;

        return view('company.suppliers.create', compact('supplierTypes'));
    }

    public function store(Request $request, TenantContext $context, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $this->validateSupplier($request, $tenantId);

        $validated['tenant_id'] = $tenantId;
        $validated['company_id'] = $companyContext->getCompanyId();
        if (empty($validated['code'])) {
            $validated['code'] = 'SUP-'.strtoupper(substr(uniqid('', true), -6));
        }
        $validated['supplier_type'] = $validated['supplier_type'] ?: 'General Supplier';
        $validated['slug'] = Str::slug($validated['name']).'-'.strtolower(Str::random(4));
        $validated['current_balance'] = $validated['opening_balance'] ?? 0;
        $validated['is_active'] = $this->resolveActiveStatus($request, true);
        unset($validated['status']);

        Supplier::create($validated);

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier created successfully!');
    }

    public function show(Request $request, Supplier $supplier): View
    {
        $activeTab = in_array($request->input('tab'), ['overview', 'purchases', 'payments', 'notes'], true)
            ? (string) $request->input('tab')
            : 'overview';

        $supplier->loadCount(['purchases', 'payments', 'creditDebitNotes']);

        $purchases = $activeTab === 'purchases'
            ? $supplier->purchases()->latest('id')->paginate(10)->withQueryString()
            : null;

        $payments = $activeTab === 'payments'
            ? $supplier->payments()->latest('id')->paginate(10)->withQueryString()
            : null;

        $notes = $activeTab === 'notes'
            ? $supplier->creditDebitNotes()->latest('id')->paginate(10)->withQueryString()
            : null;

        return view('company.suppliers.show', compact('supplier', 'activeTab', 'purchases', 'payments', 'notes'));
    }

    public function edit(Supplier $supplier): View
    {
        $supplierTypes = Supplier::SUPPLIER_TYPES;

        return view('company.suppliers.edit', compact('supplier', 'supplierTypes'));
    }

    public function update(Request $request, Supplier $supplier, TenantContext $context): RedirectResponse
    {
        $validated = $this->validateSupplier($request, $context->getTenantId(), $supplier->id);
        if (empty($validated['code'])) {
            unset($validated['code']);
        }
        $validated['supplier_type'] = $validated['supplier_type'] ?: ($supplier->supplier_type ?: 'General Supplier');
        $validated['is_active'] = $this->resolveActiveStatus($request, (bool) $supplier->is_active);
        unset($validated['status']);

        $supplier->update($validated);

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier updated successfully!');
    }

    public function toggleStatus(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('status', 'Supplier status updated successfully!');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists() || $supplier->purchaseReturns()->exists()) {
            return back()->withErrors([
                'supplier' => 'Cannot delete supplier because it has linked purchases or returns.',
            ]);
        }

        if ($supplier->payments()->exists() || $supplier->creditDebitNotes()->exists()) {
            return back()->withErrors([
                'supplier' => 'Cannot delete supplier because it has linked payments or credit/debit notes.',
            ]);
        }

        $supplier->delete();

        return redirect()->route('company.suppliers.index')->with('status', 'Supplier deleted successfully!');
    }

    private function resolveActiveStatus(Request $request, bool $default): bool
    {
        if ($request->filled('status')) {
            return $request->input('status') === 'active';
        }

        return $request->boolean('is_active', $default);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSupplier(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:50', Rule::unique('suppliers', 'code')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'supplier_type' => ['nullable', 'string', Rule::in(Supplier::SUPPLIER_TYPES)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('suppliers', 'email')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($ignoreId)],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('suppliers', 'phone')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($ignoreId)],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'gst_no' => ['nullable', 'string', 'max:100'],
            'tin_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'The supplier name is required.',
            'supplier_type.in' => 'Please select a valid supplier type.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'A supplier with this email already exists.',
            'phone.unique' => 'A supplier with this phone number already exists.',
        ]);
    }
}
