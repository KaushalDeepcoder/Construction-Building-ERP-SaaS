<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = ExpenseCategory::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        $active = $request->input('active');
        if ($active === '1') {
            $query->where('is_active', true);
        } elseif ($active === '0') {
            $query->where('is_active', false);
        }

        $categories = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('company.expense_categories.index', compact('categories'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('expense_categories', 'name')->where('tenant_id', $tenantId),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'That category already exists.',
        ]);

        ExpenseCategory::create([
            'tenant_id' => $tenantId,
            'company_id' => $companyId,
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Expense category saved.');
    }

    public function update(Request $request, ExpenseCategory $expenseCategory, TenantContext $tenantContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('expense_categories', 'name')->where('tenant_id', $tenantId)->ignore($expenseCategory->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'That category already exists.',
        ]);

        $expenseCategory->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Expense category updated.');
    }

    public function toggleStatus(ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update(['is_active' => ! $expenseCategory->is_active]);

        return back()->with('status', 'Expense category status updated.');
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        if (Expense::query()->where('expense_category_id', $expenseCategory->id)->exists()) {
            return back()->withErrors(['category' => 'Cannot delete category because it is used by existing expenses.']);
        }

        $expenseCategory->delete();

        return back()->with('status', 'Expense category deleted.');
    }
}
