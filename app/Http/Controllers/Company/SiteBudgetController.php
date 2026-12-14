<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteBudgetController extends Controller
{
    public function index(): View
    {
        $budgets = SiteBudget::query()->with('site')->latest()->paginate(20);
        $sites = Site::query()->orderBy('name')->get();

        return view('company.site_budgets.index', compact('budgets', 'sites'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'site_id' => ['required', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'cost_head' => ['required', 'string', 'max:150'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        SiteBudget::create($validated + ['spent_amount' => 0]);

        return back()->with('status', 'Site budget allocated.');
    }
}
